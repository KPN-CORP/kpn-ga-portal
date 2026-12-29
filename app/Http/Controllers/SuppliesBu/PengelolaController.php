<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\StockCtl\AreaKerja;
use App\Support\SuppliesBuAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Penunjukan pengelola:
 *  - superadmin : superadmin GA menunjuk superadmin untuk bisnis unit mana pun
 *  - admin      : superadmin bisnis unit menunjuk admin area di unitnya sendiri
 */
class PengelolaController extends Controller
{
    private const TABEL = [
        'superadmin' => ['supplies_bu_superadmin', 'id_bisnis_unit'],
        'admin'      => ['supplies_bu_admin_area', 'id_area_kerja'],
    ];

    public function index(string $jenis)
    {
        $akses = $this->akses($jenis, false);
        [$tabel] = self::TABEL[$jenis];

        $query = DB::table("$tabel as t")->join('users as u', 'u.id', '=', 't.id_user')->select('t.*', 'u.name', 'u.email');
        if ($jenis === 'superadmin') {
            $query->join('tb_bisnis_unit as b', 'b.id_bisnis_unit', '=', 't.id_bisnis_unit')->addSelect('b.nama_bisnis_unit as unit');
            $sasaran = BisnisUnit::orderBy('nama_bisnis_unit')->pluck('nama_bisnis_unit', 'id_bisnis_unit');
        } else {
            $query->join('stock_ctl_area_kerja as a', 'a.id_area_kerja', '=', 't.id_area_kerja')
                ->join('tb_bisnis_unit as b', 'b.id_bisnis_unit', '=', 'a.id_bisnis_unit')
                ->addSelect('b.nama_bisnis_unit as unit', 'a.nama_area as area')->orderBy('a.nama_area');
            if (! $akses->pusat) {
                $query->whereIn('a.id_bisnis_unit', $akses->unitSuper);
            }
            $sasaran = AreaKerja::with('bisnisUnit')->whereIn('id_bisnis_unit', $akses->unitSuper)->orderBy('nama_area')->get()
                ->mapWithKeys(fn ($a) => [$a->id_area_kerja => $a->nama_area . ' (' . ($a->bisnisUnit->nama_bisnis_unit ?? '-') . ')']);
        }

        // Admin area dipilih dari karyawan unit itu sendiri; superadmin unit boleh siapa saja
        $calon = DB::table('users as u')->join('stock_ctl_user_profil as f', 'f.id_user', '=', 'u.id')
            ->when($jenis === 'admin', fn ($q) => $q->whereIn('f.id_bisnis_unit', $akses->unitSuper))
            ->orderBy('u.name')->get(['u.id', 'u.name', 'u.email']);

        return view('supplies-bu.pengelola.index', [
            'jenis'      => $jenis,
            'baris'      => $query->orderBy('b.nama_bisnis_unit')->orderBy('u.name')->get(),
            'sasaran'    => $sasaran,
            'calon'      => $calon,
            'bolehUbah'  => $jenis === 'superadmin' || $akses->unitSuper !== [],
            'akses'      => $akses,
        ]);
    }

    public function store(Request $request, string $jenis)
    {
        $akses = $this->akses($jenis, true);
        [$tabel, $kolom] = self::TABEL[$jenis];
        $data = $request->validate([
            'id_user'   => 'required|integer|exists:users,id',
            'sasaran'   => 'required|array|min:1',
            'sasaran.*' => 'integer|distinct',
        ], ['id_user.*' => 'Pilih nama dari daftar yang tersedia.', 'sasaran.required' => 'Pilih minimal satu ' . ($jenis === 'admin' ? 'area.' : 'bisnis unit.')]);

        if ($jenis === 'superadmin') {
            abort_if(BisnisUnit::whereIn('id_bisnis_unit', $data['sasaran'])->count() !== count($data['sasaran']), 422);
        } else {
            $unitArea = AreaKerja::whereIn('id_area_kerja', $data['sasaran'])->pluck('id_bisnis_unit', 'id_area_kerja');
            $unitUser = DB::table('stock_ctl_user_profil')->where('id_user', $data['id_user'])->value('id_bisnis_unit');
            abort_if($unitArea->count() !== count($data['sasaran']) || $unitArea->contains(fn ($u) => ! $akses->kelolaUnit($u)), 403, 'Area di luar bisnis unit Anda.');
            if ($unitArea->contains(fn ($u) => $u != $unitUser)) {
                return back()->withErrors('Admin area harus karyawan di bisnis unit yang sama dengan areanya.')->withInput();
            }
        }

        DB::table($tabel)->insertOrIgnore(array_map(fn ($s) => [
            'id_user' => $data['id_user'], $kolom => $s, 'dibuat_oleh' => Auth::id(), 'created_at' => now(),
        ], $data['sasaran']));

        return back()->with('success', 'Penunjukan disimpan.');
    }

    public function destroy(string $jenis, $id)
    {
        $akses = $this->akses($jenis, true);
        [$tabel] = self::TABEL[$jenis];
        $baris = DB::table($tabel)->where('id', $id)->first();
        abort_if(! $baris, 404);
        if ($jenis === 'admin') {
            abort_unless($akses->kelolaUnit(AreaKerja::whereKey($baris->id_area_kerja)->value('id_bisnis_unit')), 403);
        }
        DB::table($tabel)->where('id', $id)->delete();

        return back()->with('success', 'Penunjukan dicabut.');
    }

    private function akses(string $jenis, bool $ubah): SuppliesBuAkses
    {
        $akses = SuppliesBuAkses::untuk(Auth::user());
        abort_unless($jenis === 'superadmin' ? $akses->pusat : ($akses->unitSuper !== [] || (! $ubah && $akses->pusat)), 403);

        return $akses;
    }
}
