<?php

namespace App\Services\KN;

use App\Services\FileCacheService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

/**
 * Gambar modul Kartu Nama: dibuat ulang (bukan disimpan mentah), ditaruh di storage/app/private/KN_kartu.
 * File tidak pernah ditimpa atau dihapus karena bisa masih dipakai pengajuan lama.
 */
class KN_GambarService
{
    private const MAKS_PIKSEL = 20_000_000; // batas aman memory_limit 128M saat gambar dibuka

    public function __construct(private FileCacheService $cache)
    {
    }

    /** @param string $kolom nama isian, supaya pesan galat muncul di tempat yang benar */
    public function simpan(UploadedFile $file, string $kolom, int $maksSisi = 2400): string
    {
        $gagal = fn (string $pesan) => throw ValidationException::withMessages([$kolom => $pesan]);

        $info = @getimagesize($file->getRealPath());
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            $gagal('Gambar harus PNG atau JPG.');
        }
        if ($info[0] * $info[1] > self::MAKS_PIKSEL) {
            $gagal('Resolusi gambar terlalu besar. Kecilkan dulu gambarnya.');
        }

        $png = $info[2] === IMAGETYPE_PNG;
        try {
            $gambar = (new ImageManager(new GdDriver()))->read($file->getRealPath())->scaleDown($maksSisi, $maksSisi);
            $isi    = (string) ($png ? $gambar->toPng() : $gambar->toJpeg(92));
        } catch (\Throwable $e) {
            $gagal('Gambar tidak bisa dibaca. Simpan ulang sebagai PNG atau JPG.');
        }

        $path = 'KN_kartu/' . now()->format('Y/m') . '/' . Str::random(32) . ($png ? '.png' : '.jpg');
        if (!Storage::disk('local')->put($path, $isi)) {
            $gagal('Gambar gagal disimpan di server.');
        }

        try {
            $this->cache->register('local', $path);
        } catch (\Throwable $e) {
            // Tidak fatal: agent Local tetap menemukan file ini lewat files/discover
            Log::warning('KN_kartu belum terdaftar untuk backup: ' . $path . ' - ' . $e->getMessage());
        }

        return $path;
    }
}
