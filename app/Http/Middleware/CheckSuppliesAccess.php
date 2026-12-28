<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckSuppliesAccess
{
    public function handle(Request $request, Closure $next, $role = 'user')
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        $access = DB::table('tb_access_menu')
            ->where('username', $user->username)
            ->first();

        if (!$access) {
            abort(403, 'Akses Supplies tidak ditemukan.');
        }

        // Untuk role user, cek supplies_user atau supplies_admin
        if ($role === 'user') {
            if (!$access->supplies_user && !$access->supplies_admin) {
                abort(403, 'Akses user Supplies diperlukan.');
            }
        }
        // Untuk role admin
        elseif ($role === 'admin') {
            if (!$access->supplies_admin) {
                abort(403, 'Akses admin Supplies diperlukan.');
            }
        }

        // Halaman grafik: hanya yang diceklis supplies_grafik di Setting Access, apa pun role Supplies-nya
        elseif ($role === 'grafik') {
            if (!($access->supplies_grafik ?? false)) {
                abort(403, 'Akses grafik Supplies diperlukan. Minta superadmin mencentang supplies_grafik di Setting Access.');
            }
        }

        session([
            'supplies_access' => [
                'is_user' => (bool)$access->supplies_user,
                'is_admin' => (bool)$access->supplies_admin,
                'is_grafik' => (bool)($access->supplies_grafik ?? false),
                'username' => $user->username,
                'user_id' => $user->id,
            ]
        ]);

        return $next($request);
    }
}