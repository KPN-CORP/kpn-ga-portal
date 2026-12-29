<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\SuppliesBu\Barang;
use App\Support\SuppliesBuAkses;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Master barang per bisnis unit. Diubah superadmin bisnis unit; superadmin GA hanya melihat. */
class BarangController extends Controller
{
    public function index(Request $request)
    {
        $akses = SuppliesBuAkses::untuk(Auth::user());
        $query = Barang::with('bisnisUnit')->orderBy('nama_barang')
            ->when(! $akses->pusat, fn ($q) => $q->whereIn('id_bisnis_unit', $akses->unitSuper))
            ->when($request->filled('id_bisnis_unit'), fn ($q) => $q->where('id_bisnis_unit', $request->id_bisnis_unit))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('nama_barang', 'like', "%{$request->search}%")->orWhere('kode_barang', 'like', "%{$request->search}%")));
        TableSort::terapkan($query, [
            'unit' => 'bisnisUnit.nama_bisnis_unit', 'kode' => 'kode_barang', 'nama' => 'nama_barang', 'satuan' => 'satuan', 'harga' => 'harga',
        ]);

        $unit = BisnisUnit::orderBy('nama_bisnis_unit')->get();

        return view('supplies-bu.barang.index', [
            'barang'     => $query->paginate(15)->withQueryString(),
            'units'      => $akses->pusat ? $unit : $unit->whereIn('id_bisnis_unit', $akses->unitSuper),
            'unitKelola' => $unit->whereIn('id_bisnis_unit', $akses->unitSuper)->values(),
            'akses'      => $akses,
        ]);
    }

    public function store(Request $request)
    {
        $idUnit = (int) $request->input('id_bisnis_unit');
        $this->wajibKelola($idUnit);

        Barang::create($this->isian($request, $idUnit) + ['id_bisnis_unit' => $idUnit]);

        return redirect()->route('supplies-bu.barang.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $barang = Barang::findOrFail($id);
        $this->wajibKelola($barang->id_bisnis_unit);

        $lama = $barang->gambar;
        $barang->update($this->isian($request, $barang->id_bisnis_unit, $barang));
        if ($lama && $barang->gambar !== $lama) {
            Storage::disk('public')->delete($lama);
        }

        return redirect()->route('supplies-bu.barang.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $barang = Barang::findOrFail($id);
        $this->wajibKelola($barang->id_bisnis_unit);

        if ($barang->permintaan()->whereIn('status', ['pending_l1', 'pending_admin'])->exists()) {
            return back()->withErrors('Barang tidak dapat dihapus karena masih ada permintaan yang menunggu persetujuan.');
        }
        if ($barang->stok()->where('jumlah', '>', 0)->exists()) {
            return back()->withErrors('Barang tidak dapat dihapus karena stoknya masih ada.');
        }
        $barang->delete(); // soft delete, riwayat tetap tersimpan

        return redirect()->route('supplies-bu.barang.index')->with('success', 'Barang dihapus. Riwayatnya tetap tersimpan.');
    }

    private function wajibKelola($idUnit): void
    {
        abort_unless(SuppliesBuAkses::untuk(Auth::user())->kelolaUnit($idUnit), 403, 'Barang hanya diatur superadmin bisnis unitnya.');
    }

    private function isian(Request $request, int $idUnit, ?Barang $barang = null): array
    {
        $data = $request->validate([
            'kode_barang'  => ['required', 'string', 'max:50', Rule::unique('supplies_bu_barang', 'kode_barang')
                ->where('id_bisnis_unit', $idUnit)->whereNull('deleted_at')->ignore($barang?->id)],
            'nama_barang'  => 'required|string|max:200',
            'satuan'       => ['nullable', Rule::in(Barang::SATUAN)],
            'harga'        => 'nullable|numeric|min:0|max:9999999999999',
            'deskripsi'    => 'nullable|string|max:2000',
            'gambar'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'hapus_gambar' => 'nullable|boolean',
        ]);
        $data['harga'] = $data['harga'] ?? 0;

        unset($data['gambar'], $data['hapus_gambar']);
        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('supplies-bu/barang', 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            $data['gambar'] = null;
        }

        return $data;
    }
}
