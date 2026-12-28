<?php

namespace App\Http\Middleware;

use App\Support\KN\KN_Akses;
use Closure;
use Illuminate\Http\Request;

/** Hak akses modul Kartu Nama (tb_access_menu). Pakai: KN_access:user | admin | superadmin */
class KN_AccessMiddleware
{
    public function handle(Request $request, Closure $next, string $peran)
    {
        $user = $request->user();

        $boleh = $user && match ($peran) {
            'user'       => KN_Akses::pemohon($user),
            'admin'      => KN_Akses::admin($user),
            'superadmin' => KN_Akses::superadmin($user),
            default      => false,
        };

        abort_unless($boleh, 403, 'Anda tidak memiliki akses ke menu Kartu Nama ini.');

        return $next($request);
    }
}
