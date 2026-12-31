<?php

namespace App\Models\Drms;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class FuelLog extends Model
{
    protected $table = 'drms_fuel_logs';

    protected $fillable = [
        'vehicle_id', 'driver_id', 'user_id', 'filling_date',
        'odometer_start', 'fuel_liters', 'fuel_price_per_liter', 'total_cost',
        'receipt_file', 'photo_dashboard_before', 'photo_dashboard_after',
        'is_draft', 'submitted_at',
        'edit_unlocked_by', 'edit_unlocked_at', 'edit_unlocked_until', 'edit_unlock_reason', 'edit_unlock_used_at',
        'is_verified', 'verified_by', 'verified_at', 'notes'
    ];

    /** Draft hanya bisa diubah/dilengkapi selama ini (dihitung dari created_at); setelahnya TERKUNCI (tidak dihapus). */
    public const DRAFT_TTL_HOURS = 6;

    /** Akses edit darurat yang dibuka superadmin berlaku sekian jam, dan sekali pakai. */
    public const EDIT_UNLOCK_TTL_HOURS = 24;

    /** Batas wajar harga per liter / kWh (Rp). Di luar ini kemungkinan salah ketik jumlah atau total. */
    public const HARGA_WAJAR = ['bbm' => [5000, 40000], 'listrik' => [1000, 10000]];

    protected $casts = [
        'filling_date' => 'date',
        'odometer_start' => 'integer',
        'fuel_liters' => 'decimal:2',
        'fuel_price_per_liter' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'is_verified' => 'boolean',
        'is_draft' => 'boolean',
        'verified_at' => 'datetime',
        'submitted_at' => 'datetime',
        'edit_unlocked_at' => 'datetime',
        'edit_unlocked_until' => 'datetime',
        'edit_unlock_used_at' => 'datetime',
    ];

    /**
     * Log yang sudah final (bukan draft). Dipakai analitik, statistik, dan verifikasi
     * supaya draft (belum ada liter/harga/foto sesudah) tidak ikut terhitung.
     */
    public function scopeSubmitted($query)
    {
        return $query->where('is_draft', 0);
    }

    public function scopeDraft($query)
    {
        return $query->where('is_draft', 1);
    }

    /** Draft yang sudah melewati batas DRAFT_TTL_HOURS -> terkunci. */
    public function scopeLockedDraft($query)
    {
        return $query->where('is_draft', 1)
            ->where('created_at', '<', now()->subHours(self::DRAFT_TTL_HOURS))
            // Draft yang dibuka superadmin (akses aktif) tidak dihitung terkunci.
            ->where(function ($q) {
                $q->whereNull('edit_unlocked_until')
                  ->orWhere('edit_unlocked_until', '<=', now())
                  ->orWhereNotNull('edit_unlock_used_at');
            });
    }

    /** Waktu draft terkunci (created_at + 6 jam, atau batas akses yang dibuka superadmin). Null untuk log final. */
    public function getDraftLocksAtAttribute()
    {
        if ($this->isDraftUnlocked()) {
            return $this->edit_unlocked_until;
        }
        return $this->is_draft && $this->created_at
            ? $this->created_at->copy()->addHours(self::DRAFT_TTL_HOURS)
            : null;
    }

    /** Ada akses darurat superadmin yang aktif (belum kedaluwarsa, belum dipakai). Berlaku untuk draft maupun log final. */
    public function hasActiveUnlock(): bool
    {
        return (bool) ($this->edit_unlocked_until
            && $this->edit_unlocked_until->isFuture()
            && !$this->edit_unlock_used_at);
    }

    /** Akses edit darurat untuk log FINAL sedang terbuka. */
    public function isEditUnlocked(): bool
    {
        return !$this->is_draft && $this->hasActiveUnlock();
    }

    /** Draft yang sudah terkunci (lewat 6 jam) lalu dibuka lagi oleh superadmin (akses aktif). */
    public function isDraftUnlocked(): bool
    {
        return $this->is_draft && $this->hasActiveUnlock();
    }

    /**
     * Siapa yang boleh membuka form edit/menyimpan perubahan.
     *  - Draft: seperti sebelumnya (batas waktu draft dicek terpisah).
     *  - Log final: TERKUNCI untuk semua orang. Superadmin DRMS boleh langsung; yang lain (driver
     *    pemilik log atau admin) hanya selama superadmin membuka akses darurat.
     */
    public function canBeEditedBy($user): bool
    {
        if (!$user) return false;
        if ($user->isDrmsSuperAdmin()) return true;
        // Draft: hanya pemilik log atau admin yang BU-nya terkait (BU kendaraan / BU driver).
        if ($this->is_draft) return $this->isOwnedBy($user) || $this->inAdminScope($user);
        if (!$this->isEditUnlocked()) return false;

        return $this->isOwnedBy($user) || $this->inAdminScope($user);
    }

    /**
     * Siapa yang boleh menghapus log (foto ikut terhapus permanen):
     *  - Superadmin DRMS: selalu.
     *  - Draft yang belum terkunci: pemilik log atau admin DRMS yang BU-nya terkait.
     *  - Log final dan draft terkunci: hanya superadmin, supaya bukti foto tidak bisa dihilangkan.
     */
    public function canBeDeletedBy($user): bool
    {
        if (!$user) return false;
        if ($user->isDrmsSuperAdmin()) return true;
        if (!$this->is_draft || $this->isDraftLocked()) return false;

        return $this->isOwnedBy($user) || $this->inAdminScope($user);
    }

    /** Pemilik log: driver di log = dia, atau dia yang menginput (user_id). */
    public function isOwnedBy($user): bool
    {
        if (!$user) return false;
        $driverId = $user->driver->id ?? null;
        return ($driverId && $this->driver_id && (int) $driverId === (int) $this->driver_id)
            || ($this->user_id && (int) $user->id === (int) $this->user_id);
    }

    /**
     * Admin DRMS (bukan superadmin) yang BU-nya = BU kendaraan ATAU BU driver log ini.
     * BU driver ikut dihitung karena reimburse driver masuk ke BU driver sendiri.
     * BU kosong tidak pernah dianggap cocok.
     */
    public function inAdminScope($user): bool
    {
        if (!$user || !$user->isDrmsAdmin()) return false;
        $buId = $user->drmsProfile->business_unit_id ?? null;
        if (!$buId) return false;

        $vehicleBu = $this->vehicle->business_unit_id ?? null;
        $driverBu  = $this->driver->business_unit_id ?? null;
        return ($vehicleBu && (int) $vehicleBu === (int) $buId)
            || ($driverBu && (int) $driverBu === (int) $buId);
    }

    /** Boleh membuka foto/struk log ini: superadmin, pemilik log, atau admin yang BU-nya terkait. */
    public function photosViewableBy($user): bool
    {
        if (!$user) return false;
        return $user->isDrmsSuperAdmin() || $this->isOwnedBy($user) || $this->inAdminScope($user);
    }

    /**
     * Boleh memverifikasi: superadmin, atau admin yang BU-nya terkait, atau admin dengan hak
     * kendaraan khusus (DrmsLogVerifier). Driver tidak boleh, termasuk log sendiri.
     */
    public function verifiableBy($user): bool
    {
        if (!$user) return false;
        if ($user->isDrmsSuperAdmin()) return true;
        if (!$user->isDrmsAdmin()) return false;

        return $this->inAdminScope($user)
            || \App\Support\DrmsLogVerifier::canVerifyVehicle($user, $this->vehicle_id);
    }

    /** Boleh membuka halaman detail log (data teks): yang boleh lihat foto atau boleh verifikasi. */
    public function viewableBy($user): bool
    {
        return $this->photosViewableBy($user) || $this->verifiableBy($user);
    }

    /** Keterangan bila harga per liter/kWh di luar HARGA_WAJAR, null bila wajar atau belum lengkap. */
    public function angkaTidakWajar(): ?string
    {
        if ($this->total_cost === null || $this->fuel_liters <= 0) {
            return null;
        }
        $listrik = strcasecmp((string) ($this->vehicle->fuel_type ?? ''), 'Listrik') === 0;
        [$min, $maks] = self::HARGA_WAJAR[$listrik ? 'listrik' : 'bbm'];
        $harga = $this->total_cost / $this->fuel_liters;
        if ($harga >= $min && $harga <= $maks) {
            return null;
        }
        $satuan = $listrik ? 'kWh' : 'liter';
        $angka = fn ($v) => preg_replace('/,00$/', '', number_format((float) $v, 2, ',', '.'));

        return $angka($this->fuel_liters) . " $satuan dengan total Rp " . $angka($this->total_cost)
            . ' = Rp ' . $angka($harga) . " per $satuan.";
    }

    public function isDraftLocked(): bool
    {
        return $this->is_draft && $this->draft_locks_at && $this->draft_locks_at->isPast();
    }

    /**
     * Batas odometer yang sah untuk satu pengisian BBM sebuah kendaraan, dihitung dari log BBM
     * kendaraan itu sendiri (draft ikut dihitung: fotonya tetap angka km asli).
     *
     *  - min : odometer tertinggi pada log bertanggal SAMA atau SEBELUM $date  -> tidak boleh di bawahnya.
     *  - max : odometer terendah pada log bertanggal SETELAH $date              -> tidak boleh di atasnya
     *          (hanya relevan untuk isi mundur / edit log lama, supaya urutan km tetap naik).
     *
     * @param  int|null $excludeId  id log yang sedang diedit (tidak dibandingkan dengan dirinya sendiri)
     * @return array{min:?int, min_date:?string, max:?int, max_date:?string}
     */
    public static function odometerBounds(int $vehicleId, string $date, ?int $excludeId = null): array
    {
        $base = static::query()
            ->where('vehicle_id', $vehicleId)
            ->whereNotNull('odometer_start')
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId));

        $lower = (clone $base)->whereDate('filling_date', '<=', $date)
            ->orderByDesc('odometer_start')->orderByDesc('id')->first(['odometer_start', 'filling_date']);
        $upper = (clone $base)->whereDate('filling_date', '>', $date)
            ->orderBy('odometer_start')->orderBy('id')->first(['odometer_start', 'filling_date']);

        return [
            'min'      => $lower ? (int) $lower->odometer_start : null,
            'min_date' => $lower ? $lower->filling_date->format('d-m-Y') : null,
            'max'      => $upper ? (int) $upper->odometer_start : null,
            'max_date' => $upper ? $upper->filling_date->format('d-m-Y') : null,
        ];
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function unlocker()
    {
        return $this->belongsTo(User::class, 'edit_unlocked_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Konsumsi dihitung dari selisih odometer antar entri
     * Tidak dihitung per entri karena tidak punya odometer_end
     */
}