<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\StockCtl\AreaKerja;
use App\Models\SuppliesBu\Barang;
use App\Models\SuppliesBu\Stok;
use App\Models\SuppliesBu\Transaksi;
use App\Support\SuppliesBuAkses;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    use PilihanArea;

    public function index(Request $request)
    {
        $akses = SuppliesBuAkses::untuk(Auth::user());
        $query = $akses->batasiArea(Stok::with('barang', 'areaKerja.bisnisUnit'))->whereHas('barang', fn ($b) => $b->whereNull('deleted_at'))
            ->when($request->filled('id_area_kerja'), fn ($q) => $q->where('id_area_kerja', $request->id_area_kerja))
            ->when($request->filled('search'), fn ($q) => $q->whereHas('barang', fn ($b) => $b->where(fn ($w) => $w
                ->where('nama_barang', 'like', "%{$request->search}%")->orWhere('kode_barang', 'like', "%{$request->search}%"))))
            ->when($request->boolean('menipis'), fn ($q) => $q->whereColumn('jumlah', '<=', 'stok_minimum'))
            ->orderBy('id_area_kerja')->orderBy('id_barang');
        TableSort::terapkan($query, [
            'area' => 'areaKerja.nama_area', 'kode' => 'barang.kode_barang', 'nama' => 'barang.nama_barang', 'jumlah' => 'jumlah',
            'minimum' => 'stok_minimum', 'update' => 'updated_at',
        ]);

        return view('supplies-bu.stok.index', [
            'stok'  => $query->paginate(15)->withQueryString(),
            'areas' => $this->areaTerlihat($akses),
            'akses' => $akses,
        ]);
    }

    public function minimum(Request $request, $id)
    {
        $request->validate(['stok_minimum' => 'required|numeric|min:0|max:9999999']);
        $stok = Stok::findOrFail($id);
        $this->wajibKelola($stok->id_area_kerja);
        $stok->update(['stok_minimum' => $request->stok_minimum]);

        return back()->with('success', 'Stok minimum berhasil diperbarui.');
    }

    /** Form stok awal ($jenis = awal) dan barang masuk ($jenis = masuk). */
    public function form(string $jenis)
    {
        $akses = SuppliesBuAkses::untuk(Auth::user());

        return view('supplies-bu.stok.form', [
            'jenis'  => $jenis,
            'areas'  => $this->areaDikelola($akses),
            'barang' => Barang::whereIn('id_bisnis_unit', $akses->unitKelola)->orderBy('nama_barang')->get(),
            'stok'   => Stok::whereIn('id_area_kerja', $akses->areaKelola)->get()
                ->mapWithKeys(fn ($s) => ["{$s->id_barang}-{$s->id_area_kerja}" => (float) $s->jumlah]),
        ]);
    }

    public function simpan(Request $request, string $jenis)
    {
        $awal = $jenis === 'awal';
        $data = $request->validate([
            'id_area_kerja' => 'required|integer',
            'id_barang'     => 'required|integer',
            'jumlah'        => 'required|numeric|min:0.01|max:9999999',
            'stok_minimum'  => 'nullable|numeric|min:0|max:9999999',
            'no_ref'        => [$awal ? 'nullable' : 'required', 'string', 'max:100'],
            'keterangan'    => 'nullable|string|max:500',
        ], ['no_ref.required' => 'Nomor referensi (faktur/PO) wajib diisi agar barang masuk bisa ditelusuri.']);

        $this->wajibKelola($data['id_area_kerja']);
        $barang = Barang::find($data['id_barang']);
        if (! $barang || $barang->id_bisnis_unit != AreaKerja::whereKey($data['id_area_kerja'])->value('id_bisnis_unit')) {
            return back()->withErrors(['id_barang' => 'Barang ini bukan milik bisnis unit area yang dipilih.'])->withInput();
        }

        $sudahAda = DB::transaction(function () use ($data, $barang, $awal) {
            $stok = Stok::kunci($barang->id, $data['id_area_kerja']);
            // Stok awal hanya sekali. Penambahan berikutnya lewat Barang Masuk supaya riwayat dan stok selalu cocok.
            if ($awal && Transaksi::where('id_barang', $barang->id)->where('id_area_kerja', $data['id_area_kerja'])->exists()) {
                return true;
            }

            $stok->jumlah += $data['jumlah'];
            if ($awal) {
                $stok->stok_minimum = $data['stok_minimum'] ?? 0;
            }
            $stok->save();

            Transaksi::create([
                'jenis'         => 'masuk',
                'id_barang'     => $barang->id,
                'id_area_kerja' => $data['id_area_kerja'],
                'jumlah'        => $data['jumlah'],
                'harga'         => $barang->harga,
                'no_ref'        => $awal ? 'STOK-AWAL' : $data['no_ref'],
                'keterangan'    => $data['keterangan'] ?? null,
                'id_user'       => Auth::id(),
            ]);

            return false;
        }, 3);

        if ($sudahAda) {
            return back()->withErrors(['id_barang' => 'Barang ini sudah punya stok di area tersebut. Gunakan menu Barang Masuk.'])->withInput();
        }

        return redirect()->route('supplies-bu.stok.index')->with('success', $awal ? 'Stok awal berhasil disimpan.' : 'Barang masuk berhasil dicatat.');
    }

    private function wajibKelola($idArea): void
    {
        abort_unless(SuppliesBuAkses::untuk(Auth::user())->kelolaArea($idArea), 403, 'Area ini di luar yang Anda kelola.');
    }
}
