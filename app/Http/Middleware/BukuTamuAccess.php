<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Halaman admin Buku Tamu: butuh tb_access_dash.bukutamu_dash = 1. */
class BukuTamuAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $punyaAkses = DB::table('tb_access_dash')
            ->where('username_access', Auth::user()->username)
            ->where('bukutamu_dash', 1)
            ->exists();

        if (!$punyaAkses) {
            return response()->view('no-access', [
                'title' => 'Akses Ditolak',
                'message' => 'Anda tidak memiliki akses ke halaman Buku Tamu',
            ], 403);
        }

        return $next($request);
    }
}
