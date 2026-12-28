<?php

namespace App\Http\Controllers\KN;

use App\Http\Controllers\Controller;
use App\Models\KN\KN_Draf;
use App\Models\KN\KN_Pengajuan;
use App\Services\FileCacheService;
use App\Support\KN\KN_Akses;
use App\Support\KN\KN_Desain;
use Illuminate\Http\Request;

/** Menyajikan gambar kartu. Path file tidak pernah berasal dari URL. */
class KN_BerkasController extends Controller
{
    private const HEADER = ['Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff'];

    public function __construct(private FileCacheService $cache)
    {
    }

    public function font(string $font, string $tebal)
    {
        abort_unless(isset(KN_Desain::FONT[$font]) && $font !== 'helvetica', 404);

        return response()->file(KN_Desain::fileFont($font, $tebal === '700'), ['Content-Type' => 'font/ttf', 'Cache-Control' => 'private, max-age=2592000']);
    }

    public function draf(Request $request, KN_Draf $draf, string $kolom)
    {
        abort_unless(isset(KN_Draf::GAMBAR[$kolom]) && $draf->$kolom, 404);
        abort_unless(KN_Akses::lihatDraf($request->user(), $draf), 403);

        return $this->cache->respond($request, 'local', $draf->$kolom, self::HEADER);
    }

    public function pengajuan(Request $request, KN_Pengajuan $pengajuan, string $kunci)
    {
        abort_unless(KN_Akses::lihatPengajuan($request->user(), $pengajuan), 403);

        if (in_array($kunci, ['kosong_depan', 'kosong_belakang'], true)) {
            $path = $pengajuan->desain[$kunci] ?? null;
        } else {
            // hanya field berjenis gambar: isi field teks bukan path
            $field = collect($pengajuan->desain['fields'])->first(fn ($f) => $f['id'] === $kunci && $f['jenis'] === 'gambar');
            $path  = $field ? ($pengajuan->isi[$kunci] ?? null) : null;
        }
        abort_unless($path, 404);

        return $this->cache->respond($request, 'local', $path, self::HEADER);
    }
}
