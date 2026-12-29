<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\StockCtl\UserProfil;
use App\Models\SuppliesBu\Barang;
use App\Models\SuppliesBu\Permintaan;
use App\Notifications\SuppliesBuKabar;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermintaanController extends Controller
{
    public function index(Request $request)
    {
        $milikSaya = fn () => Permintaan::where('id_user_pemohon', Auth::id())->saring($request);

        $counts = $milikSaya()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
        // Tab awal: yang masih menunggu, supaya permintaan yang baru diajukan langsung terlihat
        $status = isset(Permintaan::STATUS[$request->status]) ? $request->status
            : collect(['pending_l1', 'pending_admin'])->first(fn ($s) => ($counts[$s] ?? 0) > 0, 'disetujui');

        $query = $milikSaya()->with(Permintaan::RELASI)->where('status', $status)->latest()->latest('id');
        TableSort::terapkan($query, [
            'nomor' => 'id', 'tanggal' => 'created_at', 'barang' => 'barang.nama_barang', 'jumlah' => 'jumlah',
        ]);

        $profil = $this->profil();

        return view('supplies-bu.permintaan.index', [
            'permintaan' => $query->paginate(15)->withQueryString(),
            'counts'     => $counts,
            'status'     => $status,
            'halangan'   => $this->halangan($profil),
            'area'       => $profil?->areaKerja?->nama_area,
            'barang'     => $this->barangTersedia($profil?->id_area_kerja)->orderBy('nama_barang')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'submission_token'   => 'required|string|max:64',
            'items'              => 'required|array|min:1|max:5',
            'items.*.id_barang'  => 'required|integer|distinct',
            'items.*.jumlah'     => 'required|numeric|min:0.01|max:9999999',
            'items.*.keterangan' => 'required|string|max:1000',
        ], [
            'items.*.id_barang.distinct' => 'Barang yang sama tidak boleh diajukan dua kali dalam satu permintaan.',
        ], ['items.*.id_barang' => 'barang', 'items.*.jumlah' => 'jumlah', 'items.*.keterangan' => 'alasan']);

        $profil = $this->profil();
        if ($pesan = $this->halangan($profil)) {
            return back()->withErrors($pesan);
        }

        $stok = $this->barangTersedia($profil->id_area_kerja)->get()->keyBy('id');
        foreach ($data['items'] as $item) {
            $barang = $stok[$item['id_barang']] ?? null;
            if (! $barang) {
                return back()->withErrors('Barang tidak tersedia di area kerja Anda.');
            }
            if ($item['jumlah'] > $barang->tersedia) {
                return back()->withErrors("Stok {$barang->nama_barang} tidak cukup. Tersedia " . (float) $barang->tersedia . " {$barang->satuan}.");
            }
        }

        // Token sekali pakai per form: klik ganda tidak membuat permintaan dua kali
        $kunci = 'supplies_bu_ajukan:' . Auth::id() . ':' . $data['submission_token'];
        if (! Cache::add($kunci, 1, now()->addMinutes(10))) {
            return redirect()->route('supplies-bu.permintaan.index', ['status' => 'pending_l1'])
                ->with('success', 'Permintaan Anda sudah diajukan sebelumnya.');
        }

        try {
            DB::transaction(function () use ($data, $profil) {
                foreach ($data['items'] as $item) {
                    Permintaan::create([
                        'id_user_pemohon' => Auth::id(),
                        'id_bisnis_unit'  => $profil->id_bisnis_unit,
                        'id_area_kerja'   => $profil->id_area_kerja,
                        'id_barang'       => $item['id_barang'],
                        'jumlah_diminta'  => $item['jumlah'],
                        'jumlah'          => $item['jumlah'],
                        'keterangan'      => $item['keterangan'],
                        'status'          => 'pending_l1',
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Cache::forget($kunci);
            throw $e;
        }

        $jumlah = count($data['items']);
        rescue(fn () => $profil->approver->notify(new SuppliesBuKabar(
            Auth::user()->name . " mengajukan {$jumlah} permintaan E-Supplies dan memerlukan approval Anda.",
            route('supplies-bu.approval.l1.index')
        )));

        return redirect()->route('supplies-bu.permintaan.index', ['status' => 'pending_l1'])
            ->with('success', "{$jumlah} permintaan berhasil diajukan, menunggu approval atasan.");
    }

    public function batalkan($id)
    {
        // Satu UPDATE bersyarat: aman walau atasan memproses di saat yang sama
        $berhasil = Permintaan::where('id', $id)->where('id_user_pemohon', Auth::id())->where('status', 'pending_l1')
            ->update(['status' => 'dibatalkan', 'dibatalkan_at' => now()]);

        return $berhasil
            ? redirect()->route('supplies-bu.permintaan.index', ['status' => 'dibatalkan'])->with('success', 'Permintaan dibatalkan.')
            : back()->withErrors('Permintaan tidak dapat dibatalkan karena sudah diproses atau bukan milik Anda.');
    }

    private function profil(): ?UserProfil
    {
        return UserProfil::with('areaKerja', 'approver')->where('id_user', Auth::id())->first();
    }

    /** Alasan user belum bisa mengajukan, atau null. */
    private function halangan(?UserProfil $p): ?string
    {
        return match (true) {
            ! $p?->areaKerja || $p->areaKerja->id_bisnis_unit != $p->id_bisnis_unit
                => 'Area kerja Anda belum diatur atau tidak sesuai bisnis unit. Hubungi GA untuk melengkapi User Profil.',
            ! $p->approver || $p->id_approver == Auth::id()
                => 'Atasan Anda belum diatur. Hubungi GA untuk melengkapi User Profil.',
            default => null,
        };
    }

    private function barangTersedia($idArea)
    {
        return Barang::query()
            ->join('supplies_bu_stok as s', 's.id_barang', '=', 'supplies_bu_barang.id')
            ->where('s.id_area_kerja', $idArea)->where('s.jumlah', '>', 0)
            ->select('supplies_bu_barang.*', 's.jumlah as tersedia');
    }
}
