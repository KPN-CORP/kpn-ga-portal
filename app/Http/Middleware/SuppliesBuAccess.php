<?php

namespace App\Http\Middleware;

use App\Support\SuppliesBuAkses;
use Closure;
use Illuminate\Http\Request;

/** Hak akses E-Supplies Bisnis Unit. Pakai: supplies_bu.access:pemohon | pengelola | superunit | pusat */
class SuppliesBuAccess
{
    public function handle(Request $request, Closure $next, ?string $peran = null)
    {
        abort_unless(SuppliesBuAkses::siap(), 404);

        $a = SuppliesBuAkses::untuk($request->user());
        $boleh = match ($peran) {
            null        => true, // halaman atasan: isinya sudah dibatasi ke bawahan sendiri
            'pemohon'   => $a->pemohon || $a->pengelola(),
            'pengelola' => $a->pengelola(),
            'superunit' => $a->pusat || $a->unitSuper !== [],
            'pusat'     => $a->pusat,
            default     => false,
        };
        abort_unless($boleh, 403, 'Anda tidak memiliki akses ke menu E-Supplies Bisnis Unit ini.');

        return $next($request);
    }
}
