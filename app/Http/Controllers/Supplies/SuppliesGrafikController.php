<?php

namespace App\Http\Controllers\Supplies;

use App\Http\Controllers\Controller;
use App\Models\Supplies\SuppliesBarang;
use App\Models\Supplies\SuppliesPermintaan;
use App\Models\Supplies\SuppliesTransaksi;
use App\Support\SuppliesLantai;
use Illuminate\Http\Request;

/** Grafik laporan Supplies. Akses: supplies_grafik di Setting Access (lihat CheckSuppliesAccess). */
class SuppliesGrafikController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'tahun'       => 'nullable|integer|between:2000,2100',
            'lantai.*'    => 'nullable|string|max:50',
            'id_barang.*' => 'nullable|integer',
        ]);

        $daftarTahun = SuppliesPermintaan::query()->toBase()
            ->selectRaw('DISTINCT YEAR(created_at) tahun')->whereNotNull('created_at')
            ->pluck('tahun')->push(now()->year)->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
        $tahun    = (int) ($request->tahun ?: now()->year);
        $rentang  = ["{$tahun}-01-01 00:00:00", "{$tahun}-12-31 23:59:59"];

        $permintaan = SuppliesPermintaan::with('barang', 'pemohon', 'transaksiKeluar')
            ->whereBetween('created_at', $rentang)
            ->where('status', '!=', 'dibatalkan')
            ->orderByDesc('created_at')->get();

        $petaLantai = SuppliesLantai::petaPemohon();

        // Satu baris per permintaan: dipakai semua grafik dan panel detail di kanan.
        $baris = $permintaan->map(fn ($p) => [
            'bulan'     => $p->created_at->month - 1,
            'lantai'    => SuppliesLantai::untuk($p, $petaLantai),
            'pemohon'   => $p->pemohon->name ?? '-',
            'idBarang'  => (int) $p->id_barang,
            'barang'    => trim(($p->barang->nama_barang ?? '-') . ' ' . ($p->barang->kode_barang ?? '')),
            'jumlah'    => (float) $p->jumlah,
            'disetujui' => $p->jumlah_direvisi ? $p->jumlah_disetujui : null,
            // Pemakaian = jumlah yang benar-benar disetujui
            'pakai'     => $p->status === 'disetujui' ? ($p->jumlah_disetujui ?? (float) $p->jumlah) : 0,
            'satuan'    => $p->barang->satuan ?? '',
            'catatan'   => $p->keterangan,
            'status'    => $p->status,
            'tanggal'   => $p->created_at->format('d/m/Y H:i'),
            'menit'     => $p->approved_at ? intdiv(max(0, $p->approved_at->timestamp - $p->created_at->timestamp), 60) : null,
            'lama'      => $p->lama_proses,
        ])->values();

        // Lantai dan barang disaring di browser (bisa dicentang lebih dari satu), jadi data dikirim per barang
        $mutasi = SuppliesTransaksi::query()->toBase()
            ->whereBetween('tanggal', $rentang)
            ->selectRaw("id_barang, MONTH(tanggal) bulan, SUM(IF(jenis = 'masuk', jumlah, 0)) masuk, SUM(IF(jenis = 'keluar', jumlah, 0)) keluar")
            ->groupBy('id_barang', 'bulan')->get()
            ->map(fn ($m) => ['idBarang' => (int) $m->id_barang, 'bulan' => $m->bulan - 1, 'masuk' => (float) $m->masuk, 'keluar' => (float) $m->keluar]);

        // Tahun sebelumnya, untuk garis pembanding: jumlah permintaan 12 bulan per lantai dan barang
        $tahunLalu = [];
        SuppliesPermintaan::whereYear('created_at', $tahun - 1)
            ->where('status', '!=', 'dibatalkan')
            ->get(['id', 'id_barang', 'id_user_pemohon', 'lantai', 'keterangan', 'created_at'])
            ->each(function ($p) use (&$tahunLalu, $petaLantai) {
                $lantai = SuppliesLantai::untuk($p, $petaLantai);
                $kunci  = $p->id_barang . '|' . $lantai;
                $tahunLalu[$kunci] ??= ['idBarang' => (int) $p->id_barang, 'lantai' => $lantai, 'bulan' => array_fill(0, 12, 0)];
                $tahunLalu[$kunci]['bulan'][$p->created_at->month - 1]++;
            });

        return view('supplies.laporan.grafik', [
            'tahun'         => $tahun,
            'daftarTahun'   => $daftarTahun,
            'barang'        => SuppliesBarang::orderBy('nama_barang')->get()->map(fn ($b) => [
                'id'     => (int) $b->id,
                'nama'   => trim($b->nama_barang . ' ' . $b->kode_barang),
                'satuan' => $b->satuan ?? '',
            ]),
            // (array): alamat lama ?lantai=..&id_barang=.. (satu pilihan) tetap berlaku
            'fokusBarang'   => array_map('intval', array_values(array_filter((array) $request->id_barang))),
            'baris'         => $baris,
            'tahunLalu'     => array_values($tahunLalu),
            // Bulan berjalan (0-11) bila tahun ini, supaya angka yang belum selesai tidak dibandingkan
            'bulanBerjalan' => $tahun === now()->year ? now()->month - 1 : null,
            'fokusLantai'   => array_values(array_filter((array) $request->lantai)),
            'urutanLantai'  => SuppliesLantai::pilihan(),
            'mutasi'        => $mutasi,
        ]);
    }
}
