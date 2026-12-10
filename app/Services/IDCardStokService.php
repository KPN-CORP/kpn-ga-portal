<?php

namespace App\Services;

use App\Models\IDCard\IdCardItem;
use App\Models\IDCard\IdCardKartuPinjam;
use App\Models\IDCard\IdCardStokAdmin;
use App\Models\IDCard\IdCardStokLog;
use App\Models\IDCard\RequestIdCard;
use App\Models\IDCard\RequestIdCardItem;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu tempat untuk semua logika stok ID Card dan status kartu pinjam.
 *
 * STOK     : PER ADMIN. Tiap admin yang meng-approve punya stok sendiri (idcard_stok_log.user_id = pemilik).
 *            Hanya karyawan_baru / karyawan_mutasi / ganti_kartu (RequestIdCard::KATEGORI_POTONG_STOK)
 *            yang memotong, dan yang dipotong adalah stok admin yang menekan Approve.
 * PINJAM   : magang / magang_extend / visitor TIDAK menyentuh stok sama sekali.
 *            Hanya dicatat sebagai kartu Digunakan / Ada (statusKartuPinjam).
 */
class IDCardStokService
{
    // ------------------------------------------------------------------
    // STOK (per admin)
    // ------------------------------------------------------------------

    /** Item aktif berurutan. */
    public function items(): Collection
    {
        return IdCardItem::where('is_active', 1)->orderBy('urutan')->orderBy('id')->get();
    }

    private function statusStok(int $stok, int $min): string
    {
        if ($stok <= 0) {
            return 'habis';
        }
        return ($min > 0 && $stok <= $min) ? 'menipis' : 'aman';
    }

    /** Ringkasan stok milik SATU admin: saldo, minimum, kekurangan, status per item. */
    public function ringkasan(int $ownerId): Collection
    {
        $items = $this->items();
        $saldo = IdCardStokLog::where('user_id', $ownerId)
            ->select('item_id', DB::raw('SUM(qty) as total'))
            ->groupBy('item_id')->pluck('total', 'item_id');
        $mins  = IdCardStokAdmin::where('user_id', $ownerId)->pluck('min_stok', 'item_id');

        return $items->map(function (IdCardItem $i) use ($saldo, $mins) {
            $stok   = (int) ($saldo[$i->id] ?? 0);
            $min    = (int) ($mins[$i->id] ?? 0);
            $status = $this->statusStok($stok, $min);

            return (object) [
                'id'         => $i->id,
                'kode'       => $i->kode,
                'nama'       => $i->nama,
                'stok'       => $stok,
                'min_stok'   => $min,
                'kurang'     => max(0, $min - $stok),
                'status'     => $status,
                'perlu_beli' => $status !== 'aman',
            ];
        });
    }

    /** Jumlah item yang perlu dibeli oleh satu admin (badge sidebar). Tidak melempar error. */
    public function jumlahPerluBeli(int $ownerId): int
    {
        try {
            return $this->ringkasan($ownerId)->where('perlu_beli', true)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Admin yang punya akses menu Stok (diceklis stok_idcard di tb_access_menu).
     * Dipakai untuk pilihan pemilik stok dan "Stok Semua Admin": hanya yang punya akses, bukan semua admin.
     */
    public function daftarAdmin(): Collection
    {
        try {
            $usernames = DB::table('tb_access_menu')->where('stok_idcard', 1)->pluck('username');
        } catch (\Throwable $e) {
            return collect(); // kolom belum dibuat
        }

        return User::whereIn('username', $usernames)->orderBy('name')->get();
    }

    /**
     * Matriks stok semua admin (untuk superadmin).
     *
     * @return Collection berisi object {user, stok: [item_id => {stok,min_stok,status}], perlu_beli}
     */
    public function matriksSemuaAdmin(): Collection
    {
        $items = $this->items();
        $saldo = IdCardStokLog::select('user_id', 'item_id', DB::raw('SUM(qty) as total'))
            ->groupBy('user_id', 'item_id')->get()->groupBy('user_id');
        $mins  = IdCardStokAdmin::get()->groupBy('user_id');

        // Hanya admin yang punya akses Stok (riwayat stok admin yang aksesnya dicabut tidak ditampilkan di matriks)
        $ownerIds = $this->daftarAdmin()->pluck('id')->unique()->values();
        $users    = User::whereIn('id', $ownerIds)->orderBy('name')->get();

        return $users->map(function (User $u) use ($items, $saldo, $mins) {
            $s = ($saldo->get($u->id) ?? collect())->pluck('total', 'item_id');
            $m = ($mins->get($u->id) ?? collect())->pluck('min_stok', 'item_id');

            $per = [];
            $perluBeli = false;
            foreach ($items as $i) {
                $stok = (int) ($s[$i->id] ?? 0);
                $min  = (int) ($m[$i->id] ?? 0);
                $st   = $this->statusStok($stok, $min);
                $per[$i->id] = (object) ['stok' => $stok, 'min_stok' => $min, 'status' => $st];
                $perluBeli = $perluBeli || $st !== 'aman';
            }

            return (object) ['user' => $u, 'stok' => $per, 'perlu_beli' => $perluBeli];
        });
    }

    /** Saldo satu item milik satu admin (tanpa lock). */
    public function saldo(int $ownerId, int $itemId): int
    {
        return (int) IdCardStokLog::where('user_id', $ownerId)->where('item_id', $itemId)->sum('qty');
    }

    /**
     * Catat mutasi pada stok milik $ownerId. WAJIB dipanggil di dalam DB::transaction milik pemanggil
     * (baris item dikunci supaya dua proses tidak menghitung saldo bersamaan).
     *
     * @param int $qty bertanda: + masuk, - keluar
     */
    public function catat(int $ownerId, int $itemId, string $tipe, int $qty, ?int $byUserId, ?int $requestId = null, ?string $catatan = null): IdCardStokLog
    {
        IdCardItem::whereKey($itemId)->lockForUpdate()->firstOrFail();

        $saldoBaru = $this->saldo($ownerId, $itemId) + $qty;

        return IdCardStokLog::create([
            'user_id'       => $ownerId,
            'item_id'       => $itemId,
            'tipe'          => $tipe,
            'qty'           => $qty,
            'saldo_setelah' => $saldoBaru,
            'request_id'    => $requestId,
            'catatan'       => $catatan,
            'created_by'    => $byUserId,
            'created_at'    => now(),
        ]);
    }

    public function stokMasuk(int $ownerId, int $itemId, int $qty, ?int $byUserId, ?string $catatan = null): IdCardStokLog
    {
        return DB::transaction(fn () => $this->catat($ownerId, $itemId, 'masuk', abs($qty), $byUserId, null, $catatan));
    }

    /** Opname: set stok milik $ownerId ke angka hasil hitung fisik. Selisih dicatat sebagai penyesuaian. */
    public function opname(int $ownerId, int $itemId, int $stokFisik, ?int $byUserId, ?string $catatan = null): ?IdCardStokLog
    {
        return DB::transaction(function () use ($ownerId, $itemId, $stokFisik, $byUserId, $catatan) {
            IdCardItem::whereKey($itemId)->lockForUpdate()->firstOrFail();
            $selisih = $stokFisik - $this->saldo($ownerId, $itemId);
            if ($selisih === 0) {
                return null;
            }
            return $this->catat($ownerId, $itemId, 'penyesuaian', $selisih, $byUserId, null,
                trim('Opname, stok fisik ' . $stokFisik . ($catatan ? ' | ' . $catatan : '')));
        });
    }

    public function setMinimum(int $ownerId, int $itemId, int $min): void
    {
        IdCardStokAdmin::updateOrCreate(
            ['user_id' => $ownerId, 'item_id' => $itemId],
            ['min_stok' => $min]
        );
    }

    /**
     * Potong stok untuk request karyawan yang di-approve: yang berkurang adalah stok ADMIN YANG APPROVE.
     * Memakai transaksi milik pemanggil (ApprovalController). Melempar RuntimeException bila stok admin itu kurang
     * atau admin itu tidak diceklis stok_idcard (approve dibatalkan).
     *
     * Mengembalikan array ['status' => ..., 'pesan' => ...] supaya pemanggil bisa memberi tahu admin:
     *   - tidak_berlaku : kategori magang / visitor, memang tidak memotong stok
     *   - dipotong      : stok berhasil dipotong
     *
     * Request tanpa baris item (request lama sebelum fitur stok / item gagal tersimpan):
     *   - paket lengkap (karyawan_baru / mutasi / ganti_kartu): baris item dibuat dari semua item aktif qty 1
     *     (aturan yang sama dengan saat request dibuat), lalu dipotong
     *   - request_item: ditolak dengan pesan jelas, karena item yang diminta tidak diketahui
     */
    public function potongUntukRequest(RequestIdCard $req, int $approverId): array
    {
        if (!in_array($req->kategori, RequestIdCard::KATEGORI_POTONG_STOK, true)) {
            return ['status' => 'tidak_berlaku', 'pesan' => null];
        }

        // Admin tanpa akses Stok TIDAK boleh approve request yang memotong stok (melempar error, approve dibatalkan).
        if (!\App\Support\IDCardAkses::bisaUserId($approverId, \App\Support\IDCardAkses::STOK)) {
            throw new \RuntimeException('Anda tidak bisa approve request ini karena akun Anda belum diceklis akses menu Stok. Minta superadmin mencentang stok_idcard untuk akun Anda, lalu tambah stok Anda di menu Stok.');
        }

        $rows = RequestIdCardItem::with('item')->where('request_id', $req->id)->get();

        if ($rows->isEmpty()) {
            if (!in_array($req->kategori, RequestIdCard::KATEGORI_PAKET_LENGKAP, true)) {
                throw new \RuntimeException('Request item ini tidak punya data item yang diminta, sehingga stok tidak bisa dipotong. Minta pemohon membuat ulang request.');
            }

            foreach ($this->items() as $it) {
                RequestIdCardItem::firstOrCreate(
                    ['request_id' => $req->id, 'item_id' => $it->id],
                    ['qty' => 1, 'created_at' => now()]
                );
            }
            $rows = RequestIdCardItem::with('item')->where('request_id', $req->id)->get();

            if ($rows->isEmpty()) {
                throw new \RuntimeException('Daftar item ID Card (idcard_item) kosong atau tidak aktif, stok tidak bisa dipotong. Aktifkan item dulu.');
            }
        }

        foreach ($rows as $row) {
            $nama = optional($row->item)->nama ?? ('Item #' . $row->item_id);

            IdCardItem::whereKey($row->item_id)->lockForUpdate()->firstOrFail();
            $sisa = $this->saldo($approverId, $row->item_id);

            if ($sisa < $row->qty) {
                throw new \RuntimeException("Stok {$nama} Anda tidak cukup (sisa {$sisa}, diminta {$row->qty}). Tambah stok Anda dulu di menu Stok.");
            }

            $this->catat($approverId, $row->item_id, 'keluar', -1 * (int) $row->qty, $approverId, $req->id,
                "{$req->kategori_text}: {$req->nama} ({$req->nik})");
        }

        return ['status' => 'dipotong', 'pesan' => null];
    }

    // ------------------------------------------------------------------
    // KARTU PINJAM (tanpa stok)
    // ------------------------------------------------------------------

    public static function normalisasiNomor(?string $nomor): string
    {
        return mb_strtoupper(trim((string) $nomor));
    }

    /**
     * Rapikan nomor kartu yang diketik admin: trim, spasi ganda jadi satu,
     * dan nomor angka 1-2 digit di-pad jadi 2 digit (7 -> 07) supaya cocok dengan master.
     * Huruf besar/kecil dibiarkan seperti yang diketik ("Visitor 05" tetap "Visitor 05").
     */
    public static function rapikanNomor(?string $nomor): string
    {
        $n = trim((string) preg_replace('/\s+/u', ' ', (string) $nomor));
        if (preg_match('/^\d{1,2}$/', $n)) {
            $n = str_pad($n, 2, '0', STR_PAD_LEFT);
        }
        return $n;
    }

    /** Nomor yang memuat kata "done" = kebiasaan lama menandai kartu selesai; status kembali dicatat di kolom return_*. */
    public static function mengandungDone(?string $nomor): bool
    {
        return stripos((string) $nomor, 'done') !== false;
    }

    /** Nomor kartu pinjam yang statusnya "Ada" untuk jenis request (dipakai saran/datalist di form approve). */
    public function nomorTersedia(string $kategori): Collection
    {
        try {
            $jenis = match ($kategori) {
                'vip'     => ['vip'],
                'visitor' => ['visitor', 'umum'],
                default   => ['magang', 'umum'],
            };
            $kartu = IdCardKartuPinjam::where('is_active', 1)->whereIn('jenis', $jenis)->orderBy('nomor_kartu')->get();

            return $this->statusKartuPinjam($kartu)
                ->where('status', 'ada')
                ->map(fn ($r) => $r->kartu->nomor_kartu)
                ->values();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /** Daftarkan nomor kartu ke master bila belum ada (dipanggil saat approve magang/visitor). */
    public function daftarkanKartu(?string $nomor, string $kategori, ?int $userId = null): void
    {
        $nomor = self::rapikanNomor($nomor);
        if ($nomor === '' || self::mengandungDone($nomor)) {
            return;
        }
        try {
            if (IdCardKartuPinjam::where('nomor_kartu', $nomor)->exists()) {
                return;
            }
            IdCardKartuPinjam::create([
                'nomor_kartu' => $nomor,
                'jenis'       => in_array($kategori, RequestIdCard::KATEGORI_TAMU, true) ? $kategori : 'magang',
                'is_active'   => 1,
                'created_by'  => $userId,
            ]);
        } catch (\Throwable $e) {
            // Daftar kartu pinjam hanya pelengkap: jangan gagalkan approve
            \Log::warning('IDCard daftarkanKartu gagal: ' . $e->getMessage());
        }
    }

    /** True bila nomor ada di master dan ditandai tidak beredar (rusak / hilang). */
    public function kartuDitarik(?string $nomor): bool
    {
        $nomor = trim((string) $nomor);
        if ($nomor === '') {
            return false;
        }
        try {
            return IdCardKartuPinjam::where('nomor_kartu', $nomor)->where('is_active', 0)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Status tiap kartu pinjam: digunakan | ada | nonaktif, plus pemakai aktif.
     * Digunakan = ada request magang/visitor approved, is_active = 1 dengan nomor kartu itu
     *             (artinya kartu fisik belum dikembalikan ke GA).
     *
     * @param  Collection $kartu koleksi IdCardKartuPinjam
     * @return Collection berisi object {kartu, status, pemakai, periode}
     */
    public function statusKartuPinjam(Collection $kartu): Collection
    {
        $nomor = $kartu->pluck('nomor_kartu')->all();

        $pemakai = RequestIdCard::with('bisnisUnit')
            ->whereIn('nomor_kartu', $nomor)
            ->whereIn('kategori', RequestIdCard::KATEGORI_KEMBALI)
            ->where('status', 'approved')
            ->where('is_active', 1)
            ->orderBy('id')
            ->get()
            ->keyBy(fn ($r) => self::normalisasiNomor($r->nomor_kartu)); // id terbesar menimpa (terbaru)

        return $kartu->map(function (IdCardKartuPinjam $k) use ($pemakai) {
            $p = $pemakai->get(self::normalisasiNomor($k->nomor_kartu));

            if (!$k->is_active) {
                $status = 'nonaktif';
            } elseif ($p) {
                $status = 'digunakan';
            } else {
                $status = 'ada';
            }

            return (object) [
                'kartu'   => $k,
                'status'  => $status,
                'pemakai' => $p,
                'periode' => $p ? $p->periode_info : null,
            ];
        });
    }

    /** Hitung ringkas untuk kartu-kartu pinjam (dipakai halaman Kartu Pinjam dan report). */
    public function hitungKartuPinjam(): array
    {
        $semua = $this->statusKartuPinjam(IdCardKartuPinjam::orderBy('nomor_kartu')->get());

        return [
            'total'     => $semua->count(),
            'digunakan' => $semua->where('status', 'digunakan')->count(),
            'ada'       => $semua->where('status', 'ada')->count(),
            'nonaktif'  => $semua->where('status', 'nonaktif')->count(),
        ];
    }
}