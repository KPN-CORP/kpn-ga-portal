<?php
namespace App\Http\Controllers\StockCtl;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\StockCtl\AreaKerja;
use App\Models\StockCtl\Permintaan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StockDashboardController extends Controller
{
    /** Data yang dimuat ke dashboard: N bulan terakhir (termasuk bulan ini). */
    private const MAX_BULAN = 24;

    /**
     * Semua data dimuat sekali bersama halaman (tanpa AJAX), lalu difilter & diagregasi
     * di browser. Hasilnya: filter terasa instan dan tidak ada request tambahan yang
     * bisa ditolak middleware auth.
     */
    public function index()
    {
        $access   = session('stock_ctl_access');
        $isSuper  = !empty($access['is_super']);
        $lockedBu = $isSuper ? null : (int) $access['id_bisnis_unit'];

        $batasAwal = Carbon::now()->subMonths(self::MAX_BULAN - 1)->startOfMonth()->toDateString();

        // ---- Master filter ----
        $bisnisUnits = $isSuper
            ? BisnisUnit::orderBy('nama_bisnis_unit')->get()
            : BisnisUnit::where('id_bisnis_unit', $access['id_bisnis_unit'])->get();

        $areas = AreaKerja::with('bisnisUnit')
            ->when(!$isSuper, fn ($q) => $q->where('id_bisnis_unit', $access['id_bisnis_unit']))
            ->orderBy('nama_area')
            ->get()
            ->map(fn ($a) => [
                'id'      => (int) $a->id_area_kerja,
                'nama'    => $a->nama_area,
                'bu'      => (int) $a->id_bisnis_unit,
                'bu_nama' => $a->bisnisUnit->nama_bisnis_unit ?? '-',
            ])->values();

        $areaIdsScope = $isSuper ? null : $areas->pluck('id')->all();

        // ---- Permintaan: satu baris ringkas per permintaan ----
        // Unit = nama divisi pemohon (teks sebelum " (" ), sama dengan kolom Unit di Laporan.
        $unitList  = [];
        $unitIndex = [];
        $unitIdx = function ($raw) use (&$unitList, &$unitIndex) {
            $nama = trim(explode(' (', (string) $raw)[0]);
            if ($nama === '') {
                $nama = '(Tanpa Unit)';
            }
            if (!isset($unitIndex[$nama])) {
                $unitIndex[$nama] = count($unitList);
                $unitList[]       = $nama;
            }
            return $unitIndex[$nama];
        };

        // kode status: 0 disetujui, 1 ditolak, 2 pending L1, 3 dibatalkan, 4 pending admin
        $kodeStatus = [
            'disetujui' => 0, 'ditolak' => 1,
            'pending_l1' => 2, 'pending_admin' => 4,
            'dibatalkan' => 3,
        ];

        // Harga: snapshot saat disetujui (kolom harga_satuan) bila ada, kalau tidak harga barang saat ini.
        $hargaExpr = Permintaan::adaKolomHarga()
            ? 'COALESCE(p.harga_satuan, b.harga, 0)'
            : 'COALESCE(b.harga, 0)';

        // Barang & jumlah EFEKTIF: bila admin mengganti barang (substitusi), yang dihitung adalah
        // barang pengganti & jumlah pengganti (yang benar-benar dikeluarkan), bukan barang asli.
        $q = DB::table('stock_ctl_permintaan as p')
            ->join('stock_ctl_area_kerja as a', 'a.id_area_kerja', '=', 'p.id_area_kerja')
            ->leftJoin('stock_ctl_substitusi as sb', 'sb.id_permintaan', '=', 'p.id_permintaan')
            ->leftJoin('stock_ctl_barang as b', function ($j) {
                $j->whereRaw('b.id_barang = COALESCE(sb.id_barang_pengganti, p.id_barang)');
            })
            ->leftJoin('users as u', 'u.id', '=', 'p.id_user_pemohon')
            ->whereDate('p.tanggal_permintaan', '>=', $batasAwal)
            ->orderBy('p.tanggal_permintaan')
            ->orderBy('p.id_permintaan');

        if (!$isSuper) {
            // sama dengan Laporan: hanya permintaan dari pemohon di Bisnis Unit akun ini
            $q->whereExists(function ($s) use ($access) {
                $s->select(DB::raw(1))
                    ->from('stock_ctl_user_profil')
                    ->whereColumn('stock_ctl_user_profil.id_user', 'p.id_user_pemohon')
                    ->where('stock_ctl_user_profil.id_bisnis_unit', $access['id_bisnis_unit']);
            });
        }

        $hasil = $q->selectRaw(
            "DATE(p.tanggal_permintaan) as tgl,
             a.id_bisnis_unit as bu,
             p.id_area_kerja as area,
             (SELECT pr.unit FROM stock_ctl_user_profil pr WHERE pr.id_user = p.id_user_pemohon LIMIT 1) as unit,
             COALESCE(sb.id_barang_pengganti, p.id_barang) as barang,
             b.nama_barang as barang_nama,
             p.status as status,
             ROUND(COALESCE(sb.jumlah_pengganti, p.jumlah) * {$hargaExpr}) as nilai,
             COALESCE(sb.jumlah_pengganti, p.jumlah) as qty,
             p.id_user_pemohon as pemohon,
             u.name as pemohon_nama,
             p.keterangan as ket"
        )->get();

        // Barang dipisah per Bisnis Unit (tiap BU punya id barang sendiri). Di dashboard, barang dengan KODE yang
        // sama digabung jadi satu baris (diwakili id terkecil), supaya klik satu barang menampilkan SEMUA BU-nya.
        $kodePerId = DB::table('stock_ctl_barang')->pluck('kode_barang', 'id_barang');
        $idGrup = [];
        foreach ($kodePerId as $idB => $kodeB) {
            if (!isset($idGrup[$kodeB]) || $idB < $idGrup[$kodeB]) {
                $idGrup[$kodeB] = (int) $idB;
            }
        }
        $grupBarang = fn (int $idB) => isset($kodePerId[$idB]) ? $idGrup[$kodePerId[$idB]] : $idB;
        $namaGrup = [];

        $rows      = [];
        $barangIds = [];
        $pemohonNama = [];
        foreach ($hasil as $r) {
            if (!isset($kodeStatus[$r->status])) {
                continue;
            }
            $grup = $grupBarang((int) $r->barang);
            $namaGrup[$grup] = $namaGrup[$grup] ?? ($r->barang_nama ?: ('#' . $grup));
            // urutan: tanggal, bu, area, unitIdx, barang, status, nilai, qty, pemohon
            $rows[] = [
                $r->tgl,
                (int) $r->bu,
                (int) $r->area,
                $unitIdx($r->unit),
                $grup,
                $kodeStatus[$r->status],
                (int) $r->nilai,
                (float) $r->qty,  // r[7] = jumlah barang (bisa desimal)
                (int) $r->pemohon, // r[8] = id user pemohon (nama ada di payload 'pemohon')
                trim((string) ($r->ket ?? '')), // r[9] = keterangan permintaan
            ];
            $barangIds[$grup] = true;
            $pemohonNama[(int) $r->pemohon] = $r->pemohon_nama ?: ('User #' . (int) $r->pemohon);
        }

        // Permintaan dibatasi menurut BU pemohon (sama seperti Laporan & Approval Admin), sehingga bisa
        // ada permintaan ke area milik BU lain. Sertakan area/BU itu supaya namanya tampil di dashboard.
        $areaDikenal = $areas->pluck('id')->all();
        $areaExtra   = $hasil->pluck('area')->map(fn ($v) => (int) $v)->unique()->diff($areaDikenal)->values()->all();
        if ($areaExtra) {
            $extraAreas = AreaKerja::with('bisnisUnit')->whereIn('id_area_kerja', $areaExtra)->get();
            $areas = $areas->concat($extraAreas->map(fn ($a) => [
                'id'      => (int) $a->id_area_kerja,
                'nama'    => $a->nama_area,
                'bu'      => (int) $a->id_bisnis_unit,
                'bu_nama' => $a->bisnisUnit->nama_bisnis_unit ?? '-',
            ]))->values();
            $buDikenal = $bisnisUnits->pluck('id_bisnis_unit')->map(fn ($v) => (int) $v)->all();
            $buExtra   = BisnisUnit::whereIn('id_bisnis_unit', $extraAreas->pluck('id_bisnis_unit')->map(fn ($v) => (int) $v)->unique()->diff($buDikenal)->values()->all())->get();
            $bisnisUnits = $bisnisUnits->concat($buExtra)->values();
        }

        // [id grup barang, nama] - nama diambil dari barang yang benar-benar muncul di data (barang yang sudah dihapus tetap ada)
        $barangList = [];
        foreach ($namaGrup as $idB => $namaB) {
            $barangList[] = [(int) $idB, $namaB];
        }
        usort($barangList, fn ($a, $b) => strcasecmp($a[1], $b[1]));

        // Daftar pemohon [id, nama] untuk panel data & grafik pemohon teratas
        $pemohonList = collect($pemohonNama)->map(fn ($nama, $id) => [(int) $id, $nama])->sortBy(fn ($x) => mb_strtolower($x[1]))->values()->all();

        // ---- Kondisi stok saat ini, diringkas per area ----
        // inner join barang: baris stok yatim (barang sudah tidak ada) tidak ikut dihitung
        $stokQ = DB::table('stock_ctl_stok as s')
            ->join('stock_ctl_barang as bs', 'bs.id_barang', '=', 's.id_barang')
            ->whereNull('bs.deleted_at');
        if ($areaIdsScope !== null) {
            $stokQ->whereIn('s.id_area_kerja', $areaIdsScope ?: [0]);
        }
        $stok = $stokQ->selectRaw(
            'COALESCE(s.id_area_kerja, 0) as area,
             COALESCE(SUM(s.jumlah > COALESCE(s.stok_minimum, 0)), 0) as aman,
             COALESCE(SUM(s.jumlah > 0 AND s.jumlah <= COALESCE(s.stok_minimum, 0)), 0) as menipis,
             COALESCE(SUM(s.jumlah <= 0), 0) as habis'
        )->groupBy('s.id_area_kerja')->get()
            ->map(fn ($r) => [(int) $r->area, (int) $r->aman, (int) $r->menipis, (int) $r->habis])
            ->values()->all();

        $payload = [
            'batasAwal' => $batasAwal,
            'hariIni'   => Carbon::now()->toDateString(),
            'lockedBu'  => $lockedBu,
            'bus'       => $bisnisUnits->map(fn ($b) => ['id' => (int) $b->id_bisnis_unit, 'nama' => $b->nama_bisnis_unit])->values(),
            'areas'     => $areas,
            'units'     => $unitList,
            'barang'    => $barangList,
            'pemohon'   => $pemohonList,
            'rows'      => $rows,
            'stok'      => $stok,
        ];

        return view('stock-ctl.dashboard', compact('payload', 'access', 'isSuper'));
    }
}