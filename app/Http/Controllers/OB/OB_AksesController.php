<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Tambah / cabut akses OB dan Supervisor (Superadmin OB).
 * Akses OB_superadmin sendiri hanya diatur lewat halaman Setting Access.
 */
class OB_AksesController extends Controller
{
    public function index(Request $request)
    {
        // Dua query, bukan JOIN: collation users.username dan tb_access_menu.username berbeda
        $akses = DB::table('tb_access_menu')
            ->where(fn ($q) => $q->where('OB_user', 1)->orWhere('OB_supervisor', 1)->orWhere('OB_superadmin', 1))
            ->get(['username', 'OB_user', 'OB_supervisor', 'OB_superadmin'])
            ->keyBy(fn ($r) => mb_strtolower($r->username));
        $users = User::whereIn('username', $akses->pluck('username'))->orderBy('name')->get(['id', 'name', 'username']);

        $cari  = trim((string) $request->string('q'));
        $hasil = mb_strlen($cari) < 2 ? collect() : User::where(function ($q) use ($cari) {
            $like = '%' . addcslashes($cari, '%_\\') . '%';
            $q->where('name', 'like', $like)->orWhere('username', 'like', $like);
        })->orderBy('name')->limit(20)->get(['id', 'name', 'username']);

        return view('OB_monitoring.OB_akses_index', compact('akses', 'users', 'cari', 'hasil'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'peran'   => 'required|in:OB_user,OB_supervisor',
        ]);
        $user = User::findOrFail($data['user_id']);

        DB::transaction(function () use ($user, $data) {
            DB::table('tb_access_menu')->updateOrInsert(['username' => $user->username], [$data['peran'] => 1]);
            DB::table('tb_access_dash')->updateOrInsert(['username_access' => $user->username], ['OB_dash' => 1]);
        });

        return redirect()->route('OB_akses.index')->with('success', 'Akses ' . $user->name . ' ditambahkan.');
    }

    public function destroy(Request $request, User $user)
    {
        $peran = $request->validate(['peran' => 'required|in:OB_user,OB_supervisor'])['peran'];

        DB::transaction(function () use ($user, $peran) {
            $menu = DB::table('tb_access_menu')->where('username', $user->username);
            (clone $menu)->update([$peran => 0]);

            // Kartu dashboard hilang bila tidak ada peran OB yang tersisa
            $sisa = (clone $menu)->where(fn ($q) => $q->where('OB_user', 1)->orWhere('OB_supervisor', 1)->orWhere('OB_superadmin', 1))->exists();
            if (!$sisa) {
                DB::table('tb_access_dash')->where('username_access', $user->username)->update(['OB_dash' => 0]);
            }
        });

        return redirect()->route('OB_akses.index')->with('success', 'Akses ' . $user->name . ' dicabut.');
    }
}
