<?php

namespace App\Http\Controllers\Work;

use App\Http\Controllers\Controller;
use App\Models\help_m\HelpLampiran;
use App\Models\Work\WorkReport;
use App\Services\FileCacheService;
use App\Services\WorkReportHelpdeskSync;
use Illuminate\Support\Facades\Auth;

/**
 * File privat lewat route private.storage (/private-storage/{path}). Pemakainya hanya Work Report.
 * Yang boleh dibuka:
 *  - file yang tercatat di WorkReport (photo_before / photo_after), termasuk foto lama, foto dari
 *    modul OB, dan foto tiket yang dirujuk laporan;
 *  - foto tiket Helpdesk lama yang tampil di form "tiket lama" (butuh akses work_tiket_lama).
 * Keduanya hanya untuk user Work Report (isWorkUser / isWorkAdmin). Selain itu 403.
 */
class PrivateStorageController extends Controller
{
    public function show($path)
    {
        $path = (string) $path;
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")
            || str_starts_with($path, '/') || str_contains($path, '\\')) {
            abort(403);
        }

        // Cek izin dulu, sebelum menyentuh file (pastikanAda / baca file).
        abort_unless($this->bolehDilihat(Auth::user(), $path), 403, 'Anda tidak memiliki akses ke file ini.');

        app(FileCacheService::class)->pastikanAda('private/' . $path);

        $base = realpath(storage_path('app/private'));
        $full = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;
        if (!$base || !$full || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
            abort(404);
        }

        return response()->file($full);
    }

    private function bolehDilihat($user, string $path): bool
    {
        // Sama dengan syarat halaman Work Report (WorkReportController::__construct).
        if (!$user || (!$user->isWorkUser() && !$user->isWorkAdmin())) {
            return false;
        }

        if (WorkReport::where('photo_before', $path)->orWhere('photo_after', $path)->exists()) {
            return true;
        }

        return $this->fotoTiketLama($user, $path);
    }

    /**
     * Foto tiket lama yang dikirim tiketLamaDetail(): foto awal (rujukFotoPertama) atau foto hasil
     * (fotoHasil) dari tiket DONE/CLOSED yang belum punya laporan.
     */
    private function fotoTiketLama($user, string $path): bool
    {
        if (!$user->canImportOldTiket()) {
            return false;
        }

        // Tiket kandidat: lampiran dengan path persis, atau path baku help/tiket/{id}/...
        $tiketIds = HelpLampiran::where('path_file', $path)->pluck('tiket_id')->all();
        if (preg_match('#^help/tiket/(\d+)/#', $path, $m)) {
            $tiketIds[] = (int) $m[1];
        }
        $tiketIds = array_values(array_unique(array_filter($tiketIds)));
        if (!$tiketIds) {
            return false;
        }

        $tikets = WorkReportHelpdeskSync::tiketLamaQuery()->whereIn('id', $tiketIds)->with('lampiran')->get();
        foreach ($tikets as $t) {
            $boleh = WorkReportHelpdeskSync::fotoHasil($t)->pluck('path')
                ->push(WorkReportHelpdeskSync::rujukFotoPertama($t));
            if ($boleh->contains($path)) {
                return true;
            }
        }

        return false;
    }
}
