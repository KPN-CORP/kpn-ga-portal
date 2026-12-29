<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\SuppliesBu\Permintaan;
use App\Models\SuppliesBu\Stok;
use App\Models\SuppliesBu\Transaksi;
use App\Notifications\SuppliesBuKabar;
use App\Support\SuppliesBuAkses;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Persetujuan akhir oleh admin area / superadmin bisnis unit. Superadmin GA hanya melihat. */
class ApprovalAdminController extends Controller
{
    use PilihanArea;

    public function index(Request $request)
    {
        $akses   = SuppliesBuAkses::untuk(Auth::user());
        $lingkup = fn () => $akses->batasiArea(Permintaan::query())->saring($request);
        $status  = isset(Permintaan::STATUS[$request->status]) ? $request->status : 'pending_admin';

        $query = $lingkup()->with(Permintaan::RELASI)->where('status', $status);
        $status === 'pending_admin' ? $query->oldest() : $query->latest();
        TableSort::terapkan($query, [
            'nomor' => 'id', 'tanggal' => 'created_at', 'pemohon' => 'pemohon.name', 'area' => 'areaKerja.nama_area',
            'barang' => 'barang.nama_barang', 'jumlah' => 'jumlah',
        ]);
        $permintaan = $query->paginate(15)->withQueryString();

        // Sisa stok di area masing-masing permintaan
        $stok = Stok::whereIn('id_barang', $permintaan->pluck('id_barang'))->whereIn('id_area_kerja', $permintaan->pluck('id_area_kerja'))
            ->get()->mapWithKeys(fn ($s) => ["{$s->id_barang}-{$s->id_area_kerja}" => (float) $s->jumlah]);

        return view('supplies-bu.approval.admin', [
            'permintaan' => $permintaan,
            'stok'       => $stok,
            'status'     => $status,
            'counts'     => $lingkup()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'areas'      => $this->areaTerlihat($akses),
            'akses'      => $akses,
        ]);
    }

    public function approve(Request $request, $id)
    {
        $request->validate(['jumlah_setuju' => 'required|numeric|min:0.01', 'catatan' => 'nullable|string|max:500']);

        return $this->proses($id, function (Permintaan $p) use ($request) {
            $jumlah = (float) $request->jumlah_setuju;
            if ($jumlah > $p->jumlah) {
                return 'Jumlah disetujui tidak boleh melebihi yang disetujui atasan (' . (float) $p->jumlah . ').';
            }

            $stok = Stok::kunci($p->id_barang, $p->id_area_kerja);
            if ($stok->jumlah < $jumlah) {
                return "Stok tidak mencukupi. Tersedia: " . (float) $stok->jumlah . " {$p->barang->satuan}.";
            }

            $stok->decrement('jumlah', $jumlah);
            Transaksi::create([
                'jenis'         => 'keluar',
                'id_barang'     => $p->id_barang,
                'id_area_kerja' => $p->id_area_kerja,
                'jumlah'        => $jumlah,
                'harga'         => $p->barang->harga,
                'id_permintaan' => $p->id,
                'no_ref'        => $p->no_tampil,
                'keterangan'    => $request->catatan,
                'id_user'       => Auth::id(),
            ]);
            $p->update([
                'jumlah' => $jumlah, 'status' => 'disetujui', 'admin_by' => Auth::id(), 'admin_at' => now(), 'catatan_admin' => $request->catatan,
            ]);

            return null;
        });
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['alasan' => 'required|string|max:500']);

        return $this->proses($id, function (Permintaan $p) use ($request) {
            $p->update(['status' => 'ditolak', 'ditolak_by' => Auth::id(), 'ditolak_at' => now(), 'alasan_tolak' => $request->alasan]);

            return null;
        });
    }

    private function proses($id, callable $aksi)
    {
        $akses = SuppliesBuAkses::untuk(Auth::user());

        [$p, $gagal] = DB::transaction(function () use ($id, $aksi, $akses) {
            // Dikunci: dua admin yang memproses bersamaan tidak memotong stok dua kali
            $p = Permintaan::lockForUpdate()->findOrFail($id);
            abort_unless($akses->kelolaArea($p->id_area_kerja), 403, 'Permintaan ini di luar area yang Anda kelola.');

            return [$p, match (true) {
                $p->status !== 'pending_admin'      => 'Permintaan ini sudah diproses atau belum disetujui atasan.',
                $p->id_user_pemohon == Auth::id()   => 'Permintaan sendiri harus diproses admin lain atau superadmin bisnis unit.',
                default                             => $aksi($p),
            }];
        }, 3);

        if ($gagal) {
            return back()->withErrors($gagal);
        }

        $hasil = $p->status === 'disetujui' ? 'disetujui' : 'ditolak';
        rescue(fn () => $p->pemohon->notify(new SuppliesBuKabar(
            "Permintaan {$p->no_tampil} {$hasil}.", route('supplies-bu.permintaan.index', ['status' => $hasil])
        )));

        return redirect()->route('supplies-bu.approval.admin.index')->with('success', "Permintaan {$p->no_tampil} {$hasil}.");
    }
}
