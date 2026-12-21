<?php

namespace App\Services;

use App\Models\help_m\HelpKomentar;
use App\Models\help_m\HelpLampiran;
use App\Models\help_m\HelpLogStatus;
use App\Models\help_m\HelpTiket;
use App\Models\Work\WorkReport;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Sinkron Laporan Pekerjaan (work-reports) <-> Tiket Helpdesk.
 *
 * - Work report bisa mengambil data + foto pertama dari tiket (status ON_PROCESS milik PIC yang login;
 *   user dengan ga_help_full_akses boleh membantu semua tiket ON_PROCESS).
 * - Saat work report disimpan, tiket otomatis diisi hasil pekerjaan + foto,
 *   lalu langsung ditutup (ON_PROCESS -> DONE -> CLOSED).
 */
class WorkReportHelpdeskSync
{
    public static function pelangganId($user)
    {
        return optional(optional($user)->pelanggan)->id_pelanggan;
    }

    /** User dengan ga_help_full_akses boleh membantu memproses tiket ON_PROCESS milik PIC lain. */
    public static function bisaBantuSemua($user)
    {
        return $user && $user->hasFullGaHelpAccess();
    }

    /**
     * Tiket ON_PROCESS yang bisa dipilih di form laporan.
     * Biasa: hanya yang ditangani user (PIC). Full akses: semua tiket ON_PROCESS (tiket sendiri di urutan atas).
     */
    public static function tiketUntukUser($user)
    {
        $pelId = self::pelangganId($user);
        if (!$pelId) {
            return collect();
        }

        $query = HelpTiket::with(['kategori', 'lampiran', 'ditugaskanKe'])
            ->where('status', 'ON_PROCESS');

        if (self::bisaBantuSemua($user)) {
            return $query->orderByRaw('CASE WHEN ditugaskan_ke = ? THEN 0 ELSE 1 END', [$pelId])
                ->orderByDesc('id')
                ->get();
        }

        return $query->where('ditugaskan_ke', $pelId)
            ->orderByDesc('id')
            ->get();
    }

    /** Validasi tiket yang dipilih: masih ON_PROCESS dan PIC-nya user (kecuali full akses). */
    public static function ambilTiketValid($tiketId, $user)
    {
        $pelId = self::pelangganId($user);
        if (!$pelId || !$tiketId) {
            return null;
        }

        $query = HelpTiket::where('id', $tiketId)->where('status', 'ON_PROCESS');

        if (!self::bisaBantuSemua($user)) {
            $query->where('ditugaskan_ke', $pelId);
        }

        return $query->first();
    }

    /** Foto pertama tiket (lampiran awal bertipe gambar). */
    public static function fotoPertama(HelpTiket $tiket)
    {
        $lampiran = $tiket->relationLoaded('lampiran') ? $tiket->lampiran : $tiket->lampiran()->get();

        $images = $lampiran
            ->filter(function ($l) {
                return str_contains((string) $l->tipe_file, 'image');
            })
            ->sortBy('id');

        return $images->firstWhere('tipe', HelpLampiran::TYPE_INITIAL) ?? $images->first();
    }

    /**
     * Path relatif (disk private) file sebuah lampiran, atau null bila file tidak ditemukan.
     */
    public static function pathLampiran(HelpLampiran $lampiran)
    {
        $disk = Storage::disk('private');
        $candidates = [
            $lampiran->path_file,
            'help/tiket/' . $lampiran->tiket_id . '/' . basename($lampiran->path_file),
        ];
        foreach ($candidates as $rel) {
            if ($rel && $disk->exists($rel)) {
                return $rel;
            }
        }
        // Salinan Cloud sudah dihapus tetapi masih ada di Local: path tetap sah sebagai rujukan
        foreach ($candidates as $rel) {
            if ($rel && app(\App\Services\FileCacheService::class)->tersedia('local', $rel)) {
                return $rel;
            }
        }

        return null;
    }

    /**
     * Path foto pertama tiket untuk dipakai laporan SEBAGAI RUJUKAN (file yang sama, tidak disalin).
     * Return path relatif di disk private, atau null bila file tidak ditemukan.
     */
    public static function rujukFotoPertama(HelpTiket $tiket)
    {
        $lampiran = self::fotoPertama($tiket);

        return $lampiran ? self::pathLampiran($lampiran) : null;
    }

    /**
     * Tiket lama yang bisa dimasukkan ke laporan: sudah DONE/CLOSED dan belum punya laporan.
     */
    public static function tiketLamaQuery()
    {
        return HelpTiket::whereIn('status', ['DONE', 'CLOSED'])
            ->whereNotIn('id', function ($q) {
                $q->select('help_tiket_id')->from('work_reports')->whereNotNull('help_tiket_id');
            });
    }

    /** Validasi tiket lama yang dipilih (DONE/CLOSED dan belum punya laporan). */
    public static function ambilTiketLamaValid($tiketId)
    {
        return $tiketId ? self::tiketLamaQuery()->where('id', $tiketId)->first() : null;
    }

    /**
     * Foto hasil (lampiran tipe COMPLETION bertipe gambar) yang filenya masih ada.
     * Return koleksi [['id' => lampiranId, 'path' => pathRelatif], ...].
     */
    public static function fotoHasil(HelpTiket $tiket)
    {
        $lampiran = $tiket->relationLoaded('lampiran') ? $tiket->lampiran : $tiket->lampiran()->get();

        return $lampiran
            ->where('tipe', HelpLampiran::TYPE_COMPLETION)
            ->filter(function ($l) {
                return str_contains((string) $l->tipe_file, 'image');
            })
            ->sortBy('id')
            ->map(function ($l) {
                $path = self::pathLampiran($l);
                return $path ? ['id' => (int) $l->id, 'path' => $path] : null;
            })
            ->filter()
            ->values();
    }

    /**
     * Isi tiket dengan hasil laporan lalu langsung tutup.
     * Harus dipanggil di dalam DB::transaction milik pemanggil.
     *
     * @param array $fotoBaru  [['path' => 'work_report/xxx.jpg', 'label' => 'sesudah'], ...]
     */
    public static function selesaikanDanTutup(WorkReport $report, HelpTiket $tiket, $user, array $fotoBaru = [])
    {
        $pelId = self::pelangganId($user);
        if (!$pelId) {
            throw new WorkReportHelpdeskException('Data pelanggan belum terhubung, tiket tidak bisa diperbarui.');
        }

        $tiket = HelpTiket::lockForUpdate()->find($tiket->id);
        $bantu = self::bisaBantuSemua($user);
        if (!$tiket || $tiket->status !== 'ON_PROCESS' || (!$bantu && $tiket->ditugaskan_ke != $pelId)) {
            throw new WorkReportHelpdeskException('Tiket tidak lagi berstatus ON_PROCESS atau bukan tanggung jawab Anda (mungkin sudah ditutup).');
        }

        $namaUser = $user->name ?? $user->username;
        $now      = now();

        // Dibantu user full akses: PIC tiket tidak diubah, tapi pelaku dicatat di log/komentar
        $dibantu = $tiket->ditugaskan_ke != $pelId;
        $namaPic = null;
        if ($dibantu) {
            $pic     = $tiket->ditugaskan_ke ? $tiket->load('ditugaskanKe')->ditugaskanKe : null;
            $namaPic = $pic ? ($pic->nama_lengkap ?? ('ID ' . $tiket->ditugaskan_ke)) : 'belum ada PIC';
        }
        $ketBantu = $dibantu ? ' (membantu PIC: ' . $namaPic . ')' : '';

        // Foto hasil -> lampiran tiket (tipe COMPLETION).
        // File yang sama dipakai bersama (tidak disalin) supaya tidak tersimpan dobel.
        $disk = Storage::disk('private');
        foreach ($fotoBaru as $f) {
            $path = $f['path'] ?? null;
            if (!$path || !$disk->exists($path)) {
                continue;
            }
            if (HelpLampiran::where('tiket_id', $tiket->id)->where('path_file', $path)->exists()) {
                continue;
            }
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';

            HelpLampiran::create([
                'tiket_id'    => $tiket->id,
                'pengguna_id' => $pelId,
                'path_file'   => $path,
                'nama_file'   => 'laporan_pekerjaan_' . $report->id . '_' . ($f['label'] ?? 'foto') . '.' . $ext,
                'tipe_file'   => $disk->mimeType($path) ?: 'image/jpeg',
                'ukuran_file' => $disk->size($path),
                'tipe'        => HelpLampiran::TYPE_COMPLETION,
            ]);
        }

        // Data laporan -> catatan penyelesaian tiket
        $jam = $report->time_label;

        $detail = trim($report->description)
            . "\n\nLokasi: Lantai " . $report->floor . ' - ' . $report->location
            . "\nWaktu: " . $jam
            . "\n(Laporan Pekerjaan #" . $report->id . ' oleh ' . $namaUser . $ketBantu . ')';

        // Waktu DONE dibuat 1 detik lebih awal dari CLOSED agar urutan log/timeline pasti benar
        $doneAt   = $now->copy()->subSecond();
        $closedAt = $now;

        $tiket->update([
            'status'               => 'CLOSED',
            // kolom catatan_penyelesaian dibatasi agar aman bila bertipe VARCHAR(255); rincian lengkap ada di komentar
            'catatan_penyelesaian' => \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $detail), 250, '...'),
            'diselesaikan_pada'    => $doneAt,
            'ditutup_pada'         => $closedAt,
        ]);

        // Log status: ON_PROCESS -> DONE -> CLOSED (supaya timeline helpdesk tetap lengkap)
        HelpLogStatus::create([
            'tiket_id'    => $tiket->id,
            'pengguna_id' => $pelId,
            'status_lama' => 'ON_PROCESS',
            'status_baru' => 'DONE',
            'catatan'     => 'Tiket diselesaikan oleh ' . $namaUser . $ketBantu . ' melalui Laporan Pekerjaan #' . $report->id,
            'created_at'  => $doneAt,
            'updated_at'  => $doneAt,
        ]);
        HelpLogStatus::create([
            'tiket_id'    => $tiket->id,
            'pengguna_id' => $pelId,
            'status_lama' => 'DONE',
            'status_baru' => 'CLOSED',
            'catatan'     => 'Tiket ditutup otomatis dari Laporan Pekerjaan #' . $report->id,
            'created_at'  => $closedAt,
            'updated_at'  => $closedAt,
        ]);

        // Komentar rincian hasil pekerjaan (tampil di percakapan tiket)
        HelpKomentar::create([
            'tiket_id'    => $tiket->id,
            'pengguna_id' => $pelId,
            'komentar'    => "Hasil pekerjaan (dari Laporan Pekerjaan #" . $report->id . "):\n" . $detail,
            'created_at'  => $doneAt,
            'updated_at'  => $doneAt,
        ]);
        HelpKomentar::create([
            'tiket_id'          => $tiket->id,
            'pengguna_id'       => $pelId,
            'komentar'          => 'Tiket telah diselesaikan dan ditutup melalui Laporan Pekerjaan #' . $report->id,
            'pesan_sistem'      => true,
            'tipe_pesan_sistem' => 'STATUS_CHANGED',
            'created_at'        => $closedAt,
            'updated_at'        => $closedAt,
        ]);

        return $tiket;
    }

    private static function cariPathFile($lampiran)
    {
        $candidates = [
            storage_path('app/private/' . $lampiran->path_file),
            storage_path('app/' . $lampiran->path_file),
            storage_path('app/private/help/tiket/' . $lampiran->tiket_id . '/' . basename($lampiran->path_file)),
            storage_path('app/help/tiket/' . $lampiran->tiket_id . '/' . basename($lampiran->path_file)),
            storage_path('app/private/help/tiket/' . $lampiran->tiket_id . '/' . $lampiran->nama_file),
        ];

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}