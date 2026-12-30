<?php
namespace App\Http\Controllers\StockCtl;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Support\TableSort;
use App\Models\StockCtl\Opname;
use App\Models\StockCtl\DetailOpname;
use App\Models\StockCtl\Stok;
use App\Models\StockCtl\Barang;
use App\Models\StockCtl\AreaKerja;
use App\Models\StockCtl\Transaksi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpnameController extends Controller
{
    public function index(Request $request)
    {
        $access = session('stock_ctl_access');
        $query = Opname::with('areaKerja.bisnisUnit', 'user');

        if (!$access['is_super']) {
            $query->whereHas('areaKerja', function($q) use ($access) {
                $q->where('id_bisnis_unit', $access['id_bisnis_unit']);
            });
        }

        if ($request->filled('id_area')) {
            $query->where('id_area_kerja', $request->id_area);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $query->orderBy('tanggal_opname', 'desc');
        TableSort::terapkan($query, [
            'tanggal' => 'tanggal_opname',
            'area' => 'areaKerja.nama_area',
            'user' => 'user.name',
            'status' => 'status',
        ]);

        $opname = $query->paginate(15)->withQueryString();

        $areas = $access['is_super'] 
            ? AreaKerja::with('bisnisUnit')->get() 
            : AreaKerja::where('id_bisnis_unit', $access['id_bisnis_unit'])->get();

        return view('stock-ctl.opname.index', compact('opname', 'areas'));
    }

    public function create()
    {
        $access = session('stock_ctl_access');
        $areas = $access['is_super'] 
            ? AreaKerja::with('bisnisUnit')->get() 
            : AreaKerja::where('id_bisnis_unit', $access['id_bisnis_unit'])->get();
        return view('stock-ctl.opname.create', compact('areas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_area_kerja'  => 'required|exists:stock_ctl_area_kerja,id_area_kerja',
            'tanggal_opname' => 'required|date',
        ]);

        $access = session('stock_ctl_access');
        if (!$access['is_super']) {
            $area = AreaKerja::find($request->id_area_kerja);
            if (!$area || $area->id_bisnis_unit != $access['id_bisnis_unit']) {
                abort(403);
            }
        }

        $opname = Opname::create([
            'id_area_kerja'  => $request->id_area_kerja,
            'tanggal_opname' => $request->tanggal_opname,
            'id_user'        => Auth::id(),
            'status'         => 'draft',
        ]);

        return redirect()->route('stock-ctl.opname.edit', $opname->id_opname);
    }

    public function edit($id)
    {
        $opname = Opname::with('areaKerja')->findOrFail($id);
        $access = session('stock_ctl_access');
        if (!$access['is_super'] && $opname->areaKerja->id_bisnis_unit != $access['id_bisnis_unit']) {
            abort(403);
        }

        if ($opname->status === 'selesai') {
            return redirect()->route('stock-ctl.opname.show', $id);
        }

        $stok = $this->stokArea($opname)->with('barang')->get()->sortBy('barang.nama_barang');

        $details = DetailOpname::where('id_opname', $id)->get()->keyBy('id_barang');

        return view('stock-ctl.opname.edit', compact('opname', 'stok', 'details'));
    }

    public function update(Request $request, $id)
    {
        $opname = Opname::with('areaKerja')->findOrFail($id);
        $access = session('stock_ctl_access');
        if (!$access['is_super'] && $opname->areaKerja->id_bisnis_unit != $access['id_bisnis_unit']) {
            abort(403);
        }

        $request->validate([
            'items'                     => 'required|array',
            'items.*.id_barang'         => 'required|exists:stock_ctl_barang,id_barang',
            'items.*.stok_fisik'        => 'required|numeric|min:0',
            'items.*.stok_sistem'       => 'nullable|numeric',
            'items.*.keterangan'        => 'nullable|string',
        ]);

        $selesai = $request->has('selesai');

        try {
            DB::transaction(function () use ($request, $id, $selesai) {
                // Dikunci supaya opname tidak diselesaikan dua kali dan stok tidak berubah di tengah proses
                $opname = Opname::lockForUpdate()->findOrFail($id);
                if ($opname->status === 'selesai') {
                    throw ValidationException::withMessages(['items' => 'Opname ini sudah selesai dan tidak bisa diubah lagi.']);
                }
                $stokArea = $this->stokArea($opname)->with('barang')->lockForUpdate()->get()->keyBy('id_barang');

                $berubah = [];
                foreach ($request->items as $item) {
                    $stok = $stokArea[$item['id_barang']] ?? null;
                    if (! $stok) {
                        throw ValidationException::withMessages(['items' => 'Ada barang yang tidak punya stok di area ini. Muat ulang halaman lalu coba lagi.']);
                    }
                    // Stok bergerak sejak halaman dibuka: hitungan fisiknya belum tentu masih benar
                    if ($selesai && isset($item['stok_sistem']) && (float) $item['stok_sistem'] !== (float) $stok->jumlah) {
                        $berubah[] = $stok->barang->nama_barang;
                    }
                }
                if ($berubah) {
                    throw ValidationException::withMessages(['items' => 'Opname belum diselesaikan karena stok sistem berubah sejak halaman ini dibuka: '
                        . implode(', ', $berubah) . '. Periksa lagi stok fisiknya, lalu selesaikan.']);
                }

                foreach ($request->items as $item) {
                    $stok = $stokArea[$item['id_barang']];
                    $detail = DetailOpname::updateOrCreate(
                        ['id_opname' => $id, 'id_barang' => $item['id_barang']],
                        [
                            'stok_sistem' => $stok->jumlah,
                            'stok_fisik'  => $item['stok_fisik'],
                            'keterangan'  => $item['keterangan'] ?? null,
                        ]
                    );

                    $selisih = round($detail->stok_fisik - $detail->stok_sistem, 2);
                    if (! $selesai || $selisih == 0) {
                        continue;
                    }

                    $stok->update(['jumlah' => $detail->stok_fisik]);
                    Transaksi::create([
                        'jenis'          => 'opname',
                        'id_barang'      => $detail->id_barang,
                        'jumlah'         => abs($selisih),
                        'id_area_asal'   => $selisih < 0 ? $opname->id_area_kerja : null,
                        'id_area_tujuan' => $selisih > 0 ? $opname->id_area_kerja : null,
                        'keterangan'     => 'Penyesuaian opname #' . $id . ($detail->keterangan ? ': ' . $detail->keterangan : ''),
                        'id_user'        => Auth::id(),
                        'no_ref'         => 'OP-' . $id,
                    ]);
                }

                if ($selesai) {
                    $opname->update(['status' => 'selesai']);
                }
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->withErrors('Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }

        return redirect()->route('stock-ctl.opname.index')
            ->with('success', $selesai ? 'Opname selesai, stok sudah disesuaikan.' : 'Draft opname tersimpan.');
    }

    /** Stok di area opname saja (barang yang dihapus tidak ikut). */
    private function stokArea(Opname $opname)
    {
        return Stok::where('id_area_kerja', $opname->id_area_kerja)->whereHas('barang');
    }

    public function show($id)
    {
        $opname = Opname::with('areaKerja.bisnisUnit', 'user', 'details.barang')->findOrFail($id);
        $access = session('stock_ctl_access');
        if (!$access['is_super'] && $opname->areaKerja->id_bisnis_unit != $access['id_bisnis_unit']) {
            abort(403);
        }
        return view('stock-ctl.opname.show', compact('opname'));
    }
}