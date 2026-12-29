<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\AccessMenu;
use App\Support\SuppliesBuAkses;
use Illuminate\Support\Facades\Auth;

/** Pintu masuk kotak E-Supplies di dashboard: E-Supplies GA, E-Supplies Bisnis Unit, atau pilih bila punya keduanya. */
class BerandaController extends Controller
{
    public function pilih()
    {
        $user = Auth::user();
        $menu = AccessMenu::where('username', $user->username)->first();
        $ga   = $menu && ($menu->supplies_user || $menu->supplies_admin);
        $bu   = SuppliesBuAkses::siap() && SuppliesBuAkses::untuk($user)->ada();

        if (! $bu) {
            // sama seperti sebelum ada E-Supplies Bisnis Unit (termasuk pesan 403 bila tidak punya akses)
            return redirect()->route('supplies.permintaan.index');
        }
        if (! $ga) {
            return $this->masuk();
        }

        return view('supplies-bu.pilih', ['judulBu' => SuppliesBuAkses::judul($user)]);
    }

    /** Halaman pertama sesuai peran. */
    public function masuk()
    {
        $a = SuppliesBuAkses::untuk(Auth::user());

        return redirect()->route(match (true) {
            $a->pengelola() => 'supplies-bu.approval.admin.index',
            $a->pemohon     => 'supplies-bu.permintaan.index',
            default         => 'supplies-bu.approval.l1.index',
        });
    }
}
