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
            'tahun'     => 'nullable|integer|between:2000,2100',
            'lantai'    => 'nullable|string|max:50',
            'id_barang' => 'nullable|integer|exists:supplies_barang,id',
        ]);

        $daftarTahun = SuppliesPermintaan::query()->toBase()
            ->selectRaw('DISTINCT YEAR(created_at) tahun')->whereNotNull('created_at')
            ->pluck('tahun')->push(now()->year)->map(fn ($t) => (int) $t)->unique()->sortDesc()->values();
        $tahun    = (int) ($request->tahun ?: now()->year);
        $idBarang = $request->id_barang;
        $rentang  = ["{$tahun}-01-01 00:00:00", "{$tahun}-12-31 23:59:59"];

        $permintaan = SuppliesPermintaan::with('barang', 'pemohon', 'transaksiKeluar')
            ->whereBetween('created_at', $rentang)
            ->where('status', '!=', 'dibatalkan')
            ->when($idBarang, fn ($q) => $q->where('id_barang', $idBarang))
            ->orderByDesc('created_at')->get();

        $petaLantai = SuppliesLantai::petaPemohon();

        // Satu baris per permintaan: dipakai semua grafik dan panel detail di kanan.
        $baris = $permintaan->map(fn ($p) => [
            'bulan'     => $p->created_at->month - 1,
            'lantai'    => SuppliesLantai::untuk($p, $petaLantai),
            'pemohon'   => $p->pemohon->name ?? '-',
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

        $mutasi = SuppliesTransaksi::query()->toBase()
            ->whereBetween('tanggal', $rentang)
            ->when($idBarang, fn ($q) => $q->where('id_barang', $idBarang))
            ->selectRaw("MONTH(tanggal) bulan, SUM(IF(jenis = 'masuk', jumlah, 0)) masuk, SUM(IF(jenis = 'keluar', jumlah, 0)) keluar")
            ->groupBy('bulan')->get();

        // Tahun sebelumnya, untuk garis pembanding: [lantai ('-' = belum diketahui) => [12 bulan]]
        $tahunLalu = [];
        SuppliesPermintaan::whereYear('created_at', $tahun - 1)
            ->where('status', '!=', 'dibatalkan')
            ->when($idBarang, fn ($q) => $q->where('id_barang', $idBarang))
            ->get(['id', 'id_user_pemohon', 'lantai', 'keterangan', 'created_at'])
            ->each(function ($p) use (&$tahunLalu, $petaLantai) {
                $lantai = SuppliesLantai::untuk($p, $petaLantai) ?? '-';
                $tahunLalu[$lantai] ??= array_fill(0, 12, 0);
                $tahunLalu[$lantai][$p->created_at->month - 1]++;
            });

        $semuaBarang = SuppliesBarang::orderBy('nama_barang')->get();

        return view('supplies.laporan.grafik', [
            'tahun'         => $tahun,
            'daftarTahun'   => $daftarTahun,
            'barang'        => $semuaBarang,
            'barangDipilih' => $idBarang ? $semuaBarang->firstWhere('id', $idBarang) : null,
            'baris'         => $baris,
            'tahunLalu'     => (object) $tahunLalu,
            // Bulan berjalan (0-11) bila tahun ini, supaya angka yang belum selesai tidak dibandingkan
            'bulanBerjalan' => $tahun === now()->year ? now()->month - 1 : null,
            'fokusLantai'   => (string) $request->lantai,
            'urutanLantai'  => SuppliesLantai::pilihan(),
            'tanpaLantai'   => $baris->whereNull('lantai')->count(),
            'mutasiBulan'   => collect(range(1, 12))->map(fn ($b) => [
                'masuk'  => (float) $mutasi->where('bulan', $b)->sum('masuk'),
                'keluar' => (float) $mutasi->where('bulan', $b)->sum('keluar'),
            ]),
        ]);
    }
}
