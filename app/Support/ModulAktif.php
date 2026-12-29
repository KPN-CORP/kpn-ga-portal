<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Nama modul untuk halaman yang sedang dibuka, SAMA dengan judul kotak di dashboard utama
 * (tabel tb_dashboard_menu). Dipakai bar atas & judul tab browser (lihat layouts/partials/win11).
 *
 * Cara cocok: segmen pertama alamat halaman (mis. /stock-ctl/approval -> "stock-ctl")
 * dicocokkan dengan segmen pertama url/route tiap menu. Menu "main" didahulukan dari "admin",
 * jadi satu modul selalu bernama sama baik di halaman user maupun admin.
 *
 * Alamat yang satu modul tapi awalannya beda-beda (OB_beranda, OB_kerjaan, OB_izin) dicocokkan lewat
 * awalan sebelum "_".
 *
 * Peta di-cache 10 menit di cache FILE (bukan database) supaya tidak menambah query ke DB.
 */
class ModulAktif
{
    /** Alamat yang bagian dari modul lain: segmen => segmen modul induknya */
    protected const ALIAS = [
        'antaran' => 'messenger',   // halaman kurir/Antaran = bagian E-Messenger
        'supplies-bu' => 'supplies', // E-Supplies Bisnis Unit = bagian E-Supplies
    ];

    public static function nama(): ?string
    {
        $seg = strtolower((string) request()->segment(1));
        if ($seg === '') {
            return null;
        }

        $peta = self::peta();
        $seg = self::ALIAS[$seg] ?? $seg;
        // keluarga alamat: OB_kerjaan, OB_izin, ... -> "ob_*" (awalan sebelum "_")
        $keluarga = str_contains($seg, '_') ? strstr($seg, '_', true) . '_*' : null;

        return $peta[$seg] ?? ($keluarga ? ($peta[$keluarga] ?? null) : null);
    }

    /** @return array<string,string> segmen pertama => judul menu dashboard */
    protected static function peta(): array
    {
        try {
            return Cache::store('file')->remember('ga_modul_aktif_peta', 600, function () {
                $peta = [];
                $menus = DB::table('tb_dashboard_menu')
                    ->where('is_active', 1)
                    ->whereIn('type', ['main', 'admin', 'driver'])
                    ->orderByRaw("FIELD(type, 'main', 'admin', 'driver')")
                    ->orderBy('sort_order')
                    ->get(['title', 'route_name', 'url']);

                foreach ($menus as $m) {
                    $path = null;
                    if ($m->route_name && Route::has($m->route_name)) {
                        try {
                            $path = route($m->route_name, [], false);
                        } catch (\Throwable $e) {
                            $path = null;   // route butuh parameter -> pakai url
                        }
                    }
                    $path = $path ?: (string) $m->url;
                    $path = (string) (parse_url($path, PHP_URL_PATH) ?? $path);
                    $base = request()->getBasePath();               // app di subfolder (mis. /ga-portal/public)
                    if ($base !== '' && str_starts_with($path, $base)) {
                        $path = substr($path, strlen($base));
                    }
                    $seg = strtolower(explode('/', trim($path, '/'))[0] ?? '');

                    if ($seg !== '' && trim((string) $m->title) !== '') {
                        $peta[$seg] = $peta[$seg] ?? trim($m->title);
                        if (str_contains($seg, '_')) {
                            $k = strstr($seg, '_', true) . '_*';
                            $peta[$k] = $peta[$k] ?? trim($m->title);
                        }
                    }
                }

                return $peta;
            });
        } catch (\Throwable $e) {
            Log::warning('ModulAktif gagal membaca tb_dashboard_menu: ' . $e->getMessage());
            return [];
        }
    }
}
