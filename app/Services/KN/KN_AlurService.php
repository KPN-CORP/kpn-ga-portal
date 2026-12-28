<?php

namespace App\Services\KN;

use App\Models\KN\KN_Pengajuan;
use App\Models\KN\KN_Riwayat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Satu-satunya tempat status pengajuan berubah, dikunci supaya dua klik bersamaan tidak memproses dua kali. */
class KN_AlurService
{
    /**
     * @param string[] $dari  status yang boleh diproses
     * @param array    $ubah  kolom lain yang ikut diubah
     */
    public function pindah(KN_Pengajuan $p, User $oleh, array $dari, string $ke, string $aksi, ?string $catatan = null, array $ubah = []): void
    {
        DB::transaction(function () use ($p, $oleh, $dari, $ke, $aksi, $catatan, $ubah) {
            $kini = KN_Pengajuan::lockForUpdate()->findOrFail($p->id);
            // approver ikut dicek: atasan bisa sudah diganti saat halaman masih terbuka
            if (!in_array($kini->status, $dari, true) || $kini->approver_id !== $p->approver_id) {
                throw ValidationException::withMessages(['error' => 'Pengajuan ini sudah berubah. Statusnya sekarang: ' . KN_Pengajuan::STATUS[$kini->status][0] . '.']);
            }
            // email_status dikosongkan supaya status yang sama (mis. revisi kedua) tetap diemail
            $kini->update(['status' => $ke, 'status_at' => now(), 'email_status' => null] + $ubah);
            $this->catat($kini, $oleh, $aksi, $catatan);
        });
    }

    public function catat(KN_Pengajuan $p, User $oleh, string $aksi, ?string $catatan = null): void
    {
        KN_Riwayat::create(['pengajuan_id' => $p->id, 'user_id' => $oleh->id, 'aksi' => $aksi, 'catatan' => $catatan]);
    }
}
