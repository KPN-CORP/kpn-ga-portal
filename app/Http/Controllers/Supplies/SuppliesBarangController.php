<?php

namespace App\Http\Controllers\Supplies;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Supplies\SuppliesBarang;
use Illuminate\Validation\Rule;

class SuppliesBarangController extends Controller
{
    public function __construct()
    {
        $this->middleware('supplies.access:admin');
    }

    public function index(Request $request)
    {
        $query = SuppliesBarang::query();
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('kode_barang', 'like', "%{$search}%")
                  ->orWhere('nama_barang', 'like', "%{$search}%");
            });
        }
        $barang = $query->orderBy('kode_barang')->paginate(15);
        return view('supplies.barang.index', compact('barang'));
    }

    public function create()
    {
        return view('supplies.barang.create');
    }

    public function store(Request $request)
    {
        SuppliesBarang::create($this->isian($request));
        return redirect()->route('supplies.barang.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $barang = SuppliesBarang::findOrFail($id);
        return view('supplies.barang.edit', compact('barang'));
    }

    public function update(Request $request, $id)
    {
        $barang = SuppliesBarang::findOrFail($id);
        $barang->update($this->isian($request, $barang));
        return redirect()->route('supplies.barang.index')->with('success', 'Barang diperbarui.');
    }

    public function destroy($id)
    {
        $barang = SuppliesBarang::findOrFail($id);
        if ($barang->stok()->exists()) {
            return back()->withErrors('Barang tidak bisa dihapus karena memiliki stok.');
        }
        $barang->delete();
        return redirect()->route('supplies.barang.index')->with('success', 'Barang dihapus.');
    }

    /** Isian form yang sudah divalidasi. Harga / stok minimum yang dikosongkan dianggap 0 (kolomnya NOT NULL). */
    private function isian(Request $request, ?SuppliesBarang $barang = null): array
    {
        $data = $request->validate([
            'kode_barang'  => ['required', 'string', 'max:50', Rule::unique('supplies_barang', 'kode_barang')->ignore($barang?->id)],
            'nama_barang'  => 'required|string|max:200',
            'satuan'       => 'nullable|string|max:20',
            'harga'        => 'nullable|numeric|min:0|max:9999999999999',
            'lokasi_rak'   => 'nullable|string|max:100',
            'stok_minimum' => 'nullable|numeric|min:0|max:9999999999999',
            'deskripsi'    => 'nullable|string',
        ]);

        $data['harga']        = $data['harga'] ?? 0;
        $data['stok_minimum'] = $data['stok_minimum'] ?? 0;

        return $data;
    }
}
