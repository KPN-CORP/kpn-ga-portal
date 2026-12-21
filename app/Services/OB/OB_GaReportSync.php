<?php

namespace App\Services\OB;

use App\Models\OB\OB_Sabtu;
use App\Models\OB\OB_SabtuPekerjaan;
use App\Models\OB\OB_Setting;
use App\Models\Work\WorkReport;
use App\Models\Work\WorkReportCategory;
use App\Models\Work\WorkReportLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sinkron Laporan Sabtu -> GA Report (work_reports).
 *
 * Hanya pekerjaan berjenis khusus (Shampooing/Kristalisasi) dari laporan yang sudah di-submit.
 * work_reports.OB_pekerjaan_id menyimpan ID sumber, jadi submit ulang memperbarui baris yang sama.
 * Kegagalan dicatat di pekerjaan dan tidak membatalkan laporan OB.
 */
class OB_GaReportSync
{
    /** @return int jumlah pekerjaan yang gagal */
    public function laporan(OB_Sabtu $sabtu): int
    {
        return $sabtu->pekerjaan()->with(['lantai', 'jenis'])->get()
            ->reject(fn ($p) => $this->pekerjaan($sabtu, $p))->count();
    }

    public function pekerjaan(OB_Sabtu $sabtu, OB_SabtuPekerjaan $p): bool
    {
        if (!$sabtu->sudahSubmit()) {
            return true;
        }

        try {
            DB::transaction(fn () => $p->jenis_id ? $this->simpan($sabtu, $p) : $this->hapusBaris($p->id));

            $p->update([
                'sync_status' => $p->jenis_id ? 'berhasil' : 'belum',
                'sync_pesan'  => null,
                'sync_pada'   => $p->jenis_id ? now() : null,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('OB sinkron GA Report gagal, pekerjaan #' . $p->id . ': ' . $e->getMessage());
            $p->update([
                'sync_status' => 'gagal',
                'sync_pesan'  => $e instanceof \DomainException ? $e->getMessage() : 'Gagal menyimpan ke GA Report. Coba kirim ulang.',
            ]);

            return false;
        }
    }

    /** Hapus baris GA Report milik satu pekerjaan OB. Panggil di dalam transaksi pemanggil. */
    public function hapusBaris(int $pekerjaanId): void
    {
        $report = WorkReport::where('OB_pekerjaan_id', $pekerjaanId)->first();
        if (!$report) {
            return;
        }

        $this->catat($report, 'deleted', $report->toArray(), null);
        $report->delete();
    }

    private function simpan(OB_Sabtu $sabtu, OB_SabtuPekerjaan $p): void
    {
        $kategori = OB_Setting::gaKategoriId();
        if (!$kategori || !WorkReportCategory::whereKey($kategori)->exists()) {
            throw new \DomainException('Kategori GA Report belum dipilih di menu Master.');
        }
        if ($p->nama === '' || !$p->lokasi || !$p->jam_mulai || !$p->jam_selesai) {
            throw new \DomainException('Nama, area, dan jam pekerjaan belum lengkap.');
        }

        $report = WorkReport::firstOrNew(['OB_pekerjaan_id' => $p->id]);
        $lama   = $report->exists ? $report->toArray() : null;

        // Jenis ditulis di depan, kecuali nama pekerjaannya memang sudah menyebutnya
        $uraian = stripos($p->nama, $p->jenis->nama) === false ? $p->jenis->nama . ' - ' . $p->nama : $p->nama;

        $report->fill([
            'category_id'  => $kategori,
            'photo_before' => $p->foto_progress, // di GA Report kolom ini berlabel "Foto Progres"
            'photo_after'  => $p->foto_after,
            'floor'        => $p->lantai ? $p->lantai->nomor : 'Semua lantai',
            'location'     => $p->lokasi,
            'report_date'  => $sabtu->tanggal->toDateString(),
            'start_time'   => substr($p->jam_mulai, 0, 5) . ':00',
            'end_time'     => substr($p->jam_selesai, 0, 5) . ':00',
            'description'  => $uraian . "\nSupervisor: " . $sabtu->nama_supervisor,
            'created_by'   => $sabtu->created_by,
        ]);

        if ($report->exists && !$report->isDirty()) {
            return;
        }

        $report->save();
        $this->catat($report, $lama ? 'updated' : 'created', $lama, $report->fresh()->toArray());
    }

    private function catat(WorkReport $report, string $aksi, ?array $lama, ?array $baru): void
    {
        WorkReportLog::create([
            'work_report_id' => $report->id,
            'user_id'        => Auth::id(),
            'action'         => $aksi,
            'old_data'       => $lama,
            'new_data'       => $baru,
        ]);
    }
}
