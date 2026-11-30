<?php
namespace App\Http\Controllers\StockCtl;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\StockCtl\Barang;
use App\Models\StockCtl\Stok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $access  = session('stock_ctl_access');
        $isSuper = !empty($access['is_super']);

        // Admin hanya melihat barang Bisnis Unit-nya; superadmin melihat semua (bisa difilter per BU)
        $query = Barang::with('bisnisUnit')->untukAkses($access);

        if ($request->filled('search')) {
            $search = $request->search;
            // dikelompokkan supaya orWhere tidak melepas batas Bisnis Unit
            $query->where(function ($q) use ($search) {
                $q->where('kode_barang', 'like', "%{$search}%")
                  ->orWhere('nama_barang', 'like', "%{$search}%");
            });
        }
        if ($isSuper && $request->filled('id_bisnis_unit')) {
            if ($request->id_bisnis_unit === 'kosong') {
                $query->whereNull('id_bisnis_unit');
            } else {
                $query->where('id_bisnis_unit', (int) $request->id_bisnis_unit);
            }
        }

        $barang = $query->orderBy('kode_barang')->paginate(15)->withQueryString();
        $units  = $isSuper ? BisnisUnit::orderBy('nama_bisnis_unit')->get() : collect();

        return view('stock-ctl.barang.index', compact('barang', 'units'));
    }

    public function store(Request $request)
    {
        $access  = session('stock_ctl_access');
        $isSuper = !empty($access['is_super']);

        // Pemilik barang: superadmin memilih BU, admin otomatis BU-nya sendiri
        $idBu = $isSuper ? (int) $request->input('id_bisnis_unit') : (int) ($access['id_bisnis_unit'] ?? 0);
        if (!$idBu) {
            abort(403, 'Akun Anda belum memiliki Bisnis Unit.');
        }

        $request->validate([
            'id_bisnis_unit' => $isSuper ? 'required|exists:tb_bisnis_unit,id_bisnis_unit' : 'nullable',
            // kode unik per Bisnis Unit (barang yang sudah dihapus tidak dihitung)
            'kode_barang' => ['required', Rule::unique('stock_ctl_barang', 'kode_barang')
                ->where('id_bisnis_unit', $idBu)->whereNull('deleted_at')],
            'nama_barang' => 'required',
            'satuan'      => 'nullable|string|max:20',
            'harga'       => 'nullable|numeric|min:0',
            'deskripsi'   => 'nullable|string',
        ]);

        Barang::create($request->only(['kode_barang', 'nama_barang', 'satuan', 'harga', 'deskripsi']) + [
            'id_bisnis_unit' => $idBu,
        ]);

        return redirect()->route('stock-ctl.barang.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $access  = session('stock_ctl_access');
        $isSuper = !empty($access['is_super']);

        $barang = Barang::untukAkses($access)->findOrFail($id);

        // BU barang tidak boleh diubah; hanya barang yang belum punya BU yang boleh diberi BU (superadmin)
        $idBu = $barang->id_bisnis_unit;
        if ($idBu === null && $isSuper && $request->filled('id_bisnis_unit')) {
            $idBu = (int) $request->id_bisnis_unit;
        }

        $unikKode = Rule::unique('stock_ctl_barang', 'kode_barang')
            ->ignore($barang->id_barang, 'id_barang')
            ->whereNull('deleted_at');
        $idBu === null ? $unikKode->whereNull('id_bisnis_unit') : $unikKode->where('id_bisnis_unit', $idBu);

        $request->validate([
            'id_bisnis_unit' => 'nullable|exists:tb_bisnis_unit,id_bisnis_unit',
            'kode_barang'    => ['required', $unikKode],
            'nama_barang'    => 'required',
            'satuan'         => 'nullable|string|max:20',
            'harga'          => 'nullable|numeric|min:0',
            'deskripsi'      => 'nullable|string',
        ]);

        $data = $request->only(['kode_barang', 'nama_barang', 'satuan', 'harga', 'deskripsi']);
        if ($barang->id_bisnis_unit === null && $idBu !== null) {
            $data['id_bisnis_unit'] = $idBu;
        }
        $barang->update($data);

        return redirect()->route('stock-ctl.barang.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    /**
     * Hapus barang.
     * - Pernah dipakai (permintaan/transaksi/opname/dll): soft delete, riwayat tetap utuh.
     * - Belum pernah dipakai: dihapus permanen supaya data tidak menumpuk.
     */
    public function destroy($id)
    {
        $access = session('stock_ctl_access');
        $barang = Barang::untukAkses($access)->findOrFail($id);

        if ($barang->adaPermintaanBerjalan()) {
            return back()->withErrors('Barang tidak dapat dihapus karena masih ada permintaan yang menunggu persetujuan.');
        }
        if ($barang->masihAdaStok()) {
            return back()->withErrors('Barang tidak dapat dihapus karena stok masih ada. Kosongkan stoknya dulu (barang keluar / opname).');
        }

        if ($barang->punyaRiwayat()) {
            $barang->delete(); // soft delete
            return redirect()->route('stock-ctl.barang.index')
                ->with('success', 'Barang dihapus. Riwayat permintaan dan transaksi barang ini tetap tersimpan.');
        }

        DB::transaction(function () use ($barang) {
            Stok::where('id_barang', $barang->id_barang)->delete(); // hanya baris stok kosong
            $barang->forceDelete();
        });

        return redirect()->route('stock-ctl.barang.index')
            ->with('success', 'Barang dihapus permanen (belum pernah dipakai).');
    }
}
