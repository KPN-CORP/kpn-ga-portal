<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Hak akses modul Monitoring OB (tb_access_menu). Pakai: OB_access:user | supervisor | superadmin */
class OB_AccessMiddleware
{
    public function handle(Request $request, Closure $next, string $peran)
    {
        $user = $request->user();

        $boleh = $user && match ($peran) {
            'user'       => $user->isObUser(),
            'supervisor' => $user->isObSupervisor(),
            'superadmin' => $user->isObSuperadmin(),
            default      => false,
        };

        abort_unless($boleh, 403, 'Anda tidak memiliki akses ke menu Monitoring OB ini.');

        return $next($request);
    }
}
