<?php

namespace App\Support;

use App\Models\HSRM\HsrmCertificate;
use App\Models\HSRM\HsrmEquipment;
use Illuminate\Support\Collection;

/**
 * Deteksi data duplikat HSRM.
 *
 * Sertifikat dianggap ganda bila area, tipe, nomor (kolom nik) dan nama sama.
 * Nomor kosong / NA / N/A / - diabaikan (banyak data lama memakai NA untuk nomor yang belum ada).
 *
 * Peralatan tidak dicegah saat input karena unit yang sama persis (mis. APAR 6 Kg di PLANT)
 * memang sering lebih dari satu. Di halaman Duplicate Data hanya ditampilkan yang identik
 * termasuk file fotonya (atau sama-sama tanpa foto).
 */
class HsrmDuplicate
{
    private const IGNORED_NIK = ['', 'NA', 'N/A', 'N.A', 'N.A.', '-', '--', '0'];

    public static function normalize(?string $value): string
    {
        return mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $value)));
    }

    public static function isIgnoredNik(?string $nik): bool
    {
        return in_array(self::normalize($nik), self::IGNORED_NIK, true);
    }

    private static function certificateKey($areaId, $typeId, $customType, $nik, $name): ?string
    {
        if (self::isIgnoredNik($nik)) {
            return null;
        }
        $type = $typeId ? 't' . $typeId : 'c' . self::normalize($customType);
        return implode('|', [(int) $areaId, $type, self::normalize($nik), self::normalize($name)]);
    }

    /** Cari sertifikat lain yang sama dengan data form. Null bila tidak ada / nomor diabaikan. */
    public static function findCertificate(array $data, ?int $exceptId = null): ?HsrmCertificate
    {
        $key = self::certificateKey(
            $data['area_id'] ?? null,
            $data['certificate_type_id'] ?? null,
            $data['custom_certificate_type'] ?? null,
            $data['nik'] ?? null,
            $data['employee_name'] ?? null
        );
        if ($key === null) {
            return null;
        }

        // Saring kasar di SQL, cocokkan persis (normalisasi spasi/huruf) di PHP.
        $candidates = HsrmCertificate::where('area_id', $data['area_id'])
            ->where('nik', trim((string) $data['nik']))
            ->when($exceptId, fn($q) => $q->where('id', '!=', $exceptId))
            ->get();

        return $candidates->first(fn($c) => self::certificateKey(
            $c->area_id, $c->certificate_type_id, $c->custom_certificate_type, $c->nik, $c->employee_name
        ) === $key);
    }

    /**
     * Jalur VDi -> DB lambat: tahap 1 hanya menarik kolom kunci (ringan) untuk mencari kembaran,
     * tahap 2 baru menarik detail + relasi untuk baris yang kembar saja.
     *
     * @return Collection<int, Collection<int, HsrmCertificate>> grup berisi >= 2 sertifikat
     */
    public static function certificateGroups(?array $areaIds = null): Collection
    {
        $ignored = implode(',', array_map(fn($v) => \Illuminate\Support\Facades\DB::getPdo()->quote($v), self::IGNORED_NIK));

        $keys = HsrmCertificate::query()->toBase()
            ->select(['id', 'area_id', 'certificate_type_id', 'custom_certificate_type', 'nik', 'employee_name'])
            ->whereRaw("UPPER(TRIM(COALESCE(nik, ''))) NOT IN ($ignored)")
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->get();

        $idGroups = $keys
            ->groupBy(fn($c) => self::certificateKey(
                $c->area_id, $c->certificate_type_id, $c->custom_certificate_type, $c->nik, $c->employee_name
            ) ?? 'skip:' . $c->id)
            ->filter(fn($g, $k) => !str_starts_with((string) $k, 'skip:') && $g->count() > 1)
            ->map(fn($g) => $g->pluck('id')->sort()->values());

        $rows = $idGroups->isEmpty() ? collect() : HsrmCertificate::with(['area:id_area_kerja,nama_area', 'certificateType:id,name', 'pic:id,name'])
            ->select(['id', 'area_id', 'certificate_type_id', 'custom_certificate_type', 'nik', 'employee_name',
                'status_verif', 'expired_date', 'instansi_pengurusan', 'attachment_path', 'pic_user_id', 'created_at'])
            ->whereIn('id', $idGroups->flatten()->all())
            ->get()->keyBy('id');

        return self::assemble($idGroups, $rows);
    }

    private static function equipmentKey($e): string
    {
        $type = $e->equipment_type_id ? 't' . $e->equipment_type_id : 'c' . self::normalize($e->custom_equipment_type);
        $expired = $e->expired_date ? substr((string) $e->expired_date, 0, 10) : '';
        return implode('|', [
            (int) $e->area_id, $type, self::normalize($e->name), self::normalize($e->capacity),
            self::normalize($e->location), (int) $e->total_items, $expired, (string) $e->photo_path,
        ]);
    }

    /** @return Collection<int, Collection<int, HsrmEquipment>> */
    public static function equipmentGroups(?array $areaIds = null): Collection
    {
        $keys = HsrmEquipment::query()->toBase()
            ->select(['id', 'area_id', 'equipment_type_id', 'custom_equipment_type', 'name', 'capacity', 'location',
                'total_items', 'expired_date', 'photo_path'])
            ->when($areaIds !== null, fn($q) => $q->whereIn('area_id', $areaIds))
            ->get();

        $idGroups = $keys
            ->groupBy(fn($e) => self::equipmentKey($e))
            ->filter(fn($g) => $g->count() > 1)
            ->map(fn($g) => $g->pluck('id')->sort()->values());

        $rows = $idGroups->isEmpty() ? collect() : HsrmEquipment::with(['area:id_area_kerja,nama_area', 'equipmentType:id,name', 'pic:id,name'])
            ->select(['id', 'area_id', 'equipment_type_id', 'custom_equipment_type', 'name', 'capacity', 'location',
                'total_items', 'expired_date', 'photo_path', 'status_verif', 'pic_user_id', 'created_at'])
            ->whereIn('id', $idGroups->flatten()->all())
            ->get()->keyBy('id');

        return self::assemble($idGroups, $rows);
    }

    /** Susun ulang grup id menjadi grup model (urut id terkecil), buang yang sudah tidak lengkap. */
    private static function assemble(Collection $idGroups, Collection $rows): Collection
    {
        return $idGroups
            ->map(fn($ids) => $ids->map(fn($id) => $rows->get($id))->filter()->values())
            ->filter(fn($g) => $g->count() > 1)
            ->sortBy(fn($g) => $g->first()->id)
            ->values();
    }

    /**
     * Token sekali pakai dari form create: kiriman kedua dengan token yang sama (klik ganda,
     * refresh setelah submit) ditolak. Form tanpa token tetap diterima.
     */
    public static function claimSubmitToken(?string $token): bool
    {
        if (!$token) {
            return true;
        }
        return \Illuminate\Support\Facades\Cache::add('hsrm_submit:' . sha1($token), 1, now()->addHours(2));
    }

    /** Pastikan record masih punya kembaran (dipakai sebelum menghapus dari halaman Duplicate Data). */
    public static function hasTwin(string $type, $record): bool
    {
        $groups = $type === 'certificate'
            ? self::certificateGroups([$record->area_id])
            : self::equipmentGroups([$record->area_id]);

        return $groups->contains(fn($g) => $g->contains('id', $record->id));
    }
}
