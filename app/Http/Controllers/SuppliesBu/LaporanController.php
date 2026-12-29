<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\SuppliesBu\Permintaan;
use App\Models\SuppliesBu\Stok;
use App\Models\SuppliesBu\Transaksi;
use App\Support\SuppliesBuAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    use PilihanArea;

    public const JENIS = ['stok' => 'Stok', 'transaksi' => 'Barang Masuk & Keluar', 'permintaan' => 'Permintaan'];

    public function index(Request $request)
    {
        [$filter, $kepala, $query, $baris] = $this->susun($request);

        return view('supplies-bu.laporan.index', [
            'filter' => $filter,
            'kepala' => $kepala,
            'data'   => $query->paginate(20)->withQueryString()->through($baris),
            'areas'  => $this->areaTerlihat(SuppliesBuAkses::untuk(Auth::user())),
        ]);
    }

    public function excel(Request $request)
    {
        [$filter, $kepala, $query, $baris] = $this->susun($request);

        $buku  = new Spreadsheet();
        $sheet = $buku->getActiveSheet()->setTitle(substr(str_replace('&', 'dan', self::JENIS[$filter['jenis']]), 0, 31));
        $sheet->fromArray($kepala);
        $sheet->getStyle('1:1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $r = 2;
        foreach ($query->lazy(500) as $item) {
            foreach ($baris($item) as $k => $nilai) {
                // Teks disimpan sebagai teks supaya isian yang diawali "=" tidak menjadi rumus
                $sheet->setCellValueExplicit([$k + 1, $r], $nilai, is_float($nilai) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
            $r++;
        }
        foreach (range(1, count($kepala)) as $k) {
            $sheet->getColumnDimensionByColumn($k)->setAutoSize(true);
        }

        return response()->streamDownload(fn () => (new Xlsx($buku))->save('php://output'),
            'laporan_supplies_bu_' . $filter['jenis'] . '_' . now()->format('YmdHis') . '.xlsx');
    }

    /** @return array{0:array,1:string[],2:\Illuminate\Database\Eloquent\Builder,3:callable} */
    private function susun(Request $request): array
    {
        $request->validate([
            'jenis' => 'nullable|in:' . implode(',', array_keys(self::JENIS)), 'id_area_kerja' => 'nullable|integer',
            'dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari',
        ]);
        $f = [
            'jenis'  => $request->input('jenis') ?: 'stok',
            'area'   => $request->input('id_area_kerja'),
            'dari'   => $request->input('dari') ?: now()->startOfMonth()->format('Y-m-d'),
            'sampai' => $request->input('sampai') ?: now()->format('Y-m-d'),
        ];
        $akses   = SuppliesBuAkses::untuk(Auth::user());
        $lingkup = fn ($q) => $akses->batasiArea($q)->when($f['area'], fn ($w) => $w->where('id_area_kerja', $f['area']));
        $periode = fn ($q) => $q->whereDate('created_at', '>=', $f['dari'])->whereDate('created_at', '<=', $f['sampai'])->latest()->latest('id');
        $area    = fn ($m) => ($m->areaKerja->nama_area ?? '-') . ' (' . ($m->areaKerja->bisnisUnit->nama_bisnis_unit ?? '-') . ')';

        return match ($f['jenis']) {
            'stok' => [$f, ['Area', 'Kode', 'Barang', 'Satuan', 'Jumlah', 'Stok Minimum', 'Harga', 'Nilai'],
                $lingkup(Stok::with('barang', 'areaKerja.bisnisUnit'))->orderBy('id_area_kerja')->orderBy('id'),
                fn ($s) => [$area($s), $s->barang->kode_barang, $s->barang->nama_barang, $s->barang->satuan ?? '-', (float) $s->jumlah,
                    (float) $s->stok_minimum, (float) $s->barang->harga, $s->jumlah * $s->barang->harga]],
            'transaksi' => [$f, ['Tanggal', 'Jenis', 'Area', 'Kode', 'Barang', 'Jumlah', 'Satuan', 'Nilai', 'No. Referensi', 'Keterangan', 'Dicatat Oleh'],
                $periode($lingkup(Transaksi::with('barang', 'areaKerja.bisnisUnit', 'user'))),
                fn ($t) => [$t->created_at->format('d M Y H:i'), ucfirst($t->jenis), $area($t), $t->barang->kode_barang, $t->barang->nama_barang,
                    (float) $t->jumlah, $t->barang->satuan ?? '-', $t->jumlah * $t->harga, $t->no_ref ?? '-', $t->keterangan ?? '-', $t->user->name ?? '-']],
            'permintaan' => [$f, ['No.', 'Tanggal', 'Pemohon', 'Area', 'Barang', 'Diminta', 'Berlaku', 'Satuan', 'Alasan', 'Status', 'Approval L1', 'Approval Admin'],
                $periode($lingkup(Permintaan::with([...Permintaan::RELASI, 'areaKerja.bisnisUnit']))),
                fn ($p) => [$p->no_tampil, $p->created_at->format('d M Y H:i'), $p->pemohon->name ?? '-', $area($p), $p->barang->nama_barang,
                    (float) $p->jumlah_diminta, (float) $p->jumlah, $p->barang->satuan ?? '-', $p->keterangan, Permintaan::STATUS[$p->status],
                    $p->penyetujuL1->name ?? '-', $p->penyetujuAdmin->name ?? '-']],
        };
    }
}
