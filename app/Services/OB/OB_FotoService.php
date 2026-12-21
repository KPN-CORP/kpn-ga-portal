<?php

namespace App\Services\OB;

use App\Models\OB\OB_Sabtu;
use App\Models\OB\OB_SabtuPekerjaan;
use App\Models\Work\WorkReport;
use App\Services\FileCacheService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

/** Foto modul OB: kompres, simpan di storage/app/private/OB_foto, daftarkan untuk backup ke server Local. */
class OB_FotoService
{
    private const MAKS_PIKSEL = 20_000_000; // batas aman memory_limit 128M saat gambar dibuka

    public function __construct(private FileCacheService $cache)
    {
    }

    public function simpan(UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        if (!$info || $info[0] * $info[1] > self::MAKS_PIKSEL) {
            throw ValidationException::withMessages([
                'foto' => $info ? 'Resolusi foto terlalu besar. Kecilkan dulu fotonya.' : 'File bukan foto yang valid.',
            ]);
        }

        try {
            $isi = (string) (new ImageManager(new GdDriver()))->read($file->getRealPath())
                ->scaleDown(1200, 1200)->toJpeg(75);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak bisa dibaca. Gunakan JPG, PNG, atau WEBP.']);
        }

        $path = 'OB_foto/' . now()->format('Y/m') . '/' . Str::random(32) . '.jpg';
        if (!Storage::disk('local')->put($path, $isi)) {
            throw ValidationException::withMessages(['foto' => 'Foto gagal disimpan di server.']);
        }

        try {
            $this->cache->register('local', $path);
        } catch (\Throwable $e) {
            // Tidak fatal: agent Local tetap menemukan file ini lewat files/discover
            Log::warning('OB_foto belum terdaftar untuk backup: ' . $path . ' - ' . $e->getMessage());
        }

        return $path;
    }

    /** Hapus file bila tidak dipakai laporan OB maupun GA Report. Salinan backup di Local tetap ada. */
    public function hapusJikaTidakDipakai(?string $path): void
    {
        if (!$path) {
            return;
        }

        $dipakai = OB_Sabtu::where('foto_pagi', $path)->orWhere('foto_siang', $path)->exists()
            || OB_SabtuPekerjaan::where('foto_before', $path)->orWhere('foto_progress', $path)->orWhere('foto_after', $path)->exists()
            || WorkReport::where('photo_before', $path)->orWhere('photo_after', $path)->exists();

        if (!$dipakai) {
            Storage::disk('local')->delete($path);
        }
    }
}
