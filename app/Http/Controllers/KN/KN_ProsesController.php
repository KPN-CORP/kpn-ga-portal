<?php

namespace App\Http\Controllers\KN;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\KN\KN_Pengajuan;
use App\Models\User;
use App\Services\KN\KN_AlurService;
use App\Services\KN\KN_PdfService;
use App\Support\KN\KN_Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Pekerjaan admin BU: periksa, cetak, serahkan. Superadmin melihat semua BU. */
class KN_ProsesController extends Controller
{
    /** Kelompok tab => status di dalamnya */
    private const TAB = [
        'periksa' => ['Perlu diperiksa', ['menunggu_admin']],
        'cetak'   => ['Cetak & serahkan', ['disetujui', 'dicetak', 'siap']],
        'atasan'  => ['Di atasan / revisi', ['menunggu_l1', 'revisi']],
        'arsip'   => ['Arsip', ['selesai', 'ditolak', 'batal']],
    ];

    public function index(Request $request)
    {
        $bu  = KN_Akses::buAdmin($request->user());
        $tab = isset(self::TAB[$request->query('tab')]) ? $request->query('tab') : 'periksa';

        $q = KN_Pengajuan::whereIn('bisnis_unit_id', $bu);
        if (in_array((int) $request->query('bu'), $bu, true)) {
            $q->where('bisnis_unit_id', (int) $request->query('bu'));
        }
        if (($cari = trim((string) $request->query('q'))) !== '') {
            $like = '%' . addcslashes($cari, '%_\\') . '%';
            $q->where(fn ($w) => $w->whereIn('user_id', User::where('name', 'like', $like)->select('id'))
                ->when(preg_match('/^(?:kn-)?0*(\d+)$/i', $cari, $m), fn ($x) => $x->orWhere('id', $m[1])));
        }

        $hitung = (clone $q)->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $jumlah = array_map(fn ($t) => $hitung->only($t[1])->sum(), self::TAB);
        $daftar = $q->whereIn('status', self::TAB[$tab][1])->with('pemohon:id,name', 'approver:id,name', 'bu')
            ->orderBy('status_at', $tab === 'arsip' ? 'desc' : 'asc')->paginate(25)->withQueryString();

        return view('KN_kartunama.KN_proses_index', [
            'tabs' => array_map(fn ($t) => $t[0], self::TAB), 'tab' => $tab, 'jumlah' => $jumlah, 'daftar' => $daftar, 'cari' => $cari,
            'unit' => BisnisUnit::whereIn('id_bisnis_unit', $bu)->orderBy('nama_bisnis_unit')->pluck('nama_bisnis_unit', 'id_bisnis_unit'),
        ]);
    }

    public function putuskan(Request $request, KN_Pengajuan $pengajuan, KN_AlurService $alur)
    {
        $this->izin($request, $pengajuan);
        $data = $request->validate([
            'keputusan' => 'required|in:' . implode(',', KN_ApprovalController::KEPUTUSAN),
            'alasan'    => 'required_unless:keputusan,setuju|nullable|string|max:500',
        ], ['alasan.required_unless' => 'Alasan wajib diisi untuk revisi atau penolakan.']);

        [$ke, $aksi] = match ($data['keputusan']) {
            'setuju' => ['disetujui', 'Disetujui admin'],
            'revisi' => ['revisi', 'Admin minta revisi'],
            'tolak'  => ['ditolak', 'Ditolak admin'],
        };
        $alasan = $data['keputusan'] === 'setuju' ? null : $data['alasan'];
        $alur->pindah($pengajuan, $request->user(), ['menunggu_admin'], $ke, $aksi, $alasan, ['alasan' => $alasan]);

        return redirect()->route('KN_pengajuan.show', $pengajuan->id)->with('success', $aksi . '.');
    }

    /** disetujui -> dicetak -> siap -> selesai */
    public function lanjut(Request $request, KN_Pengajuan $pengajuan, KN_AlurService $alur)
    {
        $this->izin($request, $pengajuan);
        $data = $request->validate([
            'ke'           => 'required|in:dicetak,siap,selesai',
            'lokasi_ambil' => 'required_if:ke,siap|nullable|string|max:200',
        ], ['lokasi_ambil.required_if' => 'Lokasi pengambilan wajib diisi.']);

        match ($data['ke']) {
            'dicetak' => $alur->pindah($pengajuan, $request->user(), ['disetujui'], 'dicetak', 'Kartu dicetak'),
            'siap'    => $alur->pindah($pengajuan, $request->user(), ['dicetak'], 'siap', 'Siap diambil', $data['lokasi_ambil'], ['lokasi_ambil' => $data['lokasi_ambil']]),
            'selesai' => $alur->pindah($pengajuan, $request->user(), ['siap'], 'selesai', 'Diserahkan admin'),
        };

        return redirect()->route('KN_pengajuan.show', $pengajuan->id)->with('success', 'Status diperbarui.');
    }

    /** Ambil ulang atasan dari approver pengganti / HCIS, mis. karena atasannya sudah pindah. */
    public function atasan(Request $request, KN_Pengajuan $pengajuan, KN_AlurService $alur)
    {
        $this->izin($request, $pengajuan);
        $baru = $pengajuan->pemohon ? KN_Akses::atasan($pengajuan->pemohon) : null;
        if (!$baru || $baru->id === $pengajuan->approver_id) {
            return back()->with('error', $baru ? 'Atasannya masih sama. Ubah dulu approver pengganti di Setting Access.' : 'Atasan pemohon tidak ditemukan. Atur approver pengganti di Setting Access.');
        }
        $alur->pindah($pengajuan, $request->user(), ['menunggu_l1'], 'menunggu_l1', 'Atasan diganti', $baru->name, ['approver_id' => $baru->id]);
        KN_Akses::tampilkanMenu($baru);

        return back()->with('success', 'Atasan diganti menjadi ' . $baru->name . '.');
    }

    public function pdf(Request $request, KN_Pengajuan $pengajuan, KN_PdfService $pdf)
    {
        $this->izin($request, $pengajuan);
        abort_unless(in_array($pengajuan->status, ['menunggu_admin', 'disetujui', 'dicetak', 'siap', 'selesai'], true), 404);

        $nama = $pengajuan->nomor() . '-' . Str::slug($pengajuan->pemohon?->name ?? 'kartu') . '-' . $pengajuan->jumlah . 'pcs.pdf';

        return $pdf->buat($pengajuan)->download($nama);
    }

    private function izin(Request $request, KN_Pengajuan $p): void
    {
        abort_unless(KN_Akses::kelolaBu($request->user(), $p->bisnis_unit_id), 403, 'Pengajuan ini milik BU lain.');
    }
}
