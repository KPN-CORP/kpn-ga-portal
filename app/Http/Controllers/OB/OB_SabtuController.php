<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Master;
use App\Models\OB\OB_Sabtu;
use App\Models\OB\OB_SabtuPekerjaan;
use App\Services\FileCacheService;
use App\Services\OB\OB_FotoService;
use App\Services\OB\OB_GaReportSync;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Form 3: Laporan Sabtu (Supervisor).
 * Baris pekerjaan dan foto langsung tersimpan saat ditambah (draft); teksnya tersimpan saat tombol simpan ditekan.
 */
class OB_SabtuController extends Controller
{
    public function __construct(private OB_FotoService $foto, private OB_GaReportSync $sync)
    {
    }

    public function index()
    {
        $laporan = OB_Sabtu::withCount([
            'pekerjaan',
            'pekerjaan as gagal_count' => fn ($q) => $q->where('sync_status', 'gagal'),
        ])->orderByDesc('tanggal')->orderByDesc('id')->paginate(15);

        $area    = OB_Master::pilihan('area');
        $tanggal = today()->isSaturday() ? today() : today()->previous('Saturday');

        $vendor  = \App\Models\OB\OB_Setting::vendor();

        return view('OB_monitoring.OB_sabtu_index', compact('laporan', 'area', 'tanggal', 'vendor'));
    }

    /** Identitas vendor untuk PDF Laporan Sabtu. */
    public function identitas(Request $request)
    {
        $data = $request->validate([
            'vendor_nama' => 'nullable|string|max:100',
            'vendor_gm'   => 'nullable|string|max:100',
            'vendor_om'   => 'nullable|string|max:100',
            'vendor_supervisor' => 'nullable|string|max:100',
            'vendor_pelapor'    => 'nullable|string|max:100',
            'vendor_jabatan'    => 'nullable|string|max:150',
        ]);
        \App\Models\OB\OB_Setting::simpanVendor($data);

        return redirect()->route('OB_sabtu.index')->with('success', 'Identitas laporan disimpan.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
            'area'    => ['required', Rule::exists('OB_master', 'nama')->where('jenis', 'area')],
        ], ['tanggal.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.', 'area.required' => 'Pilih area.']);

        $sabtu = OB_Sabtu::createOrFirst($data, [
            'nama_supervisor' => \App\Models\OB\OB_Setting::vendor()['vendor_supervisor'] ?: Auth::user()->name,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('OB_sabtu.edit', $sabtu)->with(
            $sabtu->wasRecentlyCreated ? 'success' : 'error',
            $sabtu->wasRecentlyCreated ? 'Draft dibuat.' : 'Laporan tanggal dan area ini sudah ada, jadi dibuka yang lama.'
        );
    }

    public function edit(OB_Sabtu $sabtu)
    {
        $sabtu->load('pekerjaan');

        return view('OB_monitoring.OB_sabtu_edit', ['sabtu' => $sabtu, 'saran' => $this->saranNama()] + $this->pilihan($sabtu->pekerjaan));
    }

    public function update(Request $request, OB_Sabtu $sabtu)
    {
        $data = $request->validate([
            'nama_supervisor' => 'required|string|max:100',
            'mp_shift1'       => 'required|integer|min:0|max:999',
            'mp_shift2'       => 'required|integer|min:0|max:999',
            'rencana'         => 'nullable|string|max:5000',
            'pekerjaan'               => 'nullable|array',
            'pekerjaan.*.nama'        => 'nullable|string|max:200',
            'pekerjaan.*.lantai_id'   => 'nullable|integer|exists:OB_lantai,id',
            'pekerjaan.*.jenis_id'    => ['nullable', 'integer', Rule::exists('OB_master', 'id')->where('jenis', 'jenis_khusus')],
            'pekerjaan.*.lokasi'      => 'nullable|string|max:100',
            'pekerjaan.*.jam_mulai'   => 'nullable|date_format:H:i',
            'pekerjaan.*.jam_selesai' => 'nullable|date_format:H:i',
        ], ['nama_supervisor.required' => 'Nama supervisor wajib diisi.', 'mp_shift1.required' => 'Man power shift 1 wajib diisi.', 'mp_shift2.required' => 'Man power shift 2 wajib diisi.']);

        // Laporan yang sudah submit tidak kembali jadi draft
        $submit = $request->input('aksi') === 'submit' || $sabtu->sudahSubmit();
        $isian  = $data['pekerjaan'] ?? [];
        unset($data['pekerjaan']);

        // Yang sudah submit divalidasi dulu supaya laporan resmi tidak tersimpan setengah lengkap.
        // Draft disimpan dulu, baru diperiksa, supaya isian tidak hilang.
        if ($sabtu->sudahSubmit() && ($salah = $this->periksa($sabtu, $isian))) {
            return back()->withInput()->withErrors($salah);
        }

        DB::transaction(function () use ($sabtu, $data, $isian) {
            $sabtu->update($data);
            foreach ($sabtu->pekerjaan()->get() as $p) {
                if (isset($isian[$p->id])) {
                    $p->update(array_merge(
                        array_fill_keys(['lantai_id', 'jenis_id', 'lokasi', 'jam_mulai', 'jam_selesai'], null),
                        $isian[$p->id],
                        ['nama' => trim((string) ($isian[$p->id]['nama'] ?? ''))]
                    ));
                }
            }
        });

        if (!$submit) {
            return redirect()->route('OB_sabtu.edit', $sabtu)->with('success', 'Draft disimpan.');
        }

        if (!$sabtu->sudahSubmit()) {
            if ($salah = $this->periksa($sabtu, $isian)) {
                return redirect()->route('OB_sabtu.edit', $sabtu)->withErrors($salah)->with('error', 'Tersimpan sebagai draft. Lengkapi dulu sebelum submit.');
            }
            $sabtu->update(['status' => 'submit', 'submitted_at' => now()]);
        }

        return $this->hasilSync($sabtu, 'Laporan tersimpan');
    }

    public function sync(OB_Sabtu $sabtu)
    {
        abort_unless($sabtu->sudahSubmit(), 422, 'Laporan masih draft.');

        return $this->hasilSync($sabtu, 'Kirim ulang selesai');
    }

    public function destroy(OB_Sabtu $sabtu)
    {
        $foto = $sabtu->semuaFoto();

        DB::transaction(function () use ($sabtu) {
            foreach ($sabtu->pekerjaan as $p) {
                $this->sync->hapusBaris($p->id);
            }
            $sabtu->delete();
        });

        $foto->each(fn ($path) => $this->foto->hapusJikaTidakDipakai($path));

        return redirect()->route('OB_sabtu.index')->with('success', 'Laporan dihapus.');
    }

    public function tambahPekerjaan(OB_Sabtu $sabtu)
    {
        $p = $sabtu->pekerjaan()->create()->refresh();

        return response()->json([
            'html' => view('OB_monitoring.OB_sabtu_pekerjaan', ['p' => $p, 'sabtu' => $sabtu] + $this->pilihan(collect()))->render(),
        ]);
    }

    public function hapusPekerjaan(OB_Sabtu $sabtu, OB_SabtuPekerjaan $pekerjaan)
    {
        abort_unless($pekerjaan->sabtu_id === $sabtu->id, 404);
        $foto = [$pekerjaan->foto_before, $pekerjaan->foto_progress, $pekerjaan->foto_after];

        DB::transaction(function () use ($pekerjaan) {
            $this->sync->hapusBaris($pekerjaan->id);
            $pekerjaan->delete();
        });

        foreach ($foto as $path) {
            $this->foto->hapusJikaTidakDipakai($path);
        }

        return response()->json(['ok' => true]);
    }

    /** Unggah satu foto (atau hapus bila tidak ada file). Satu foto per request karena batas upload PHP. */
    public function foto(Request $request, OB_Sabtu $sabtu)
    {
        $data = $request->validate([
            'slot'      => 'required|in:pagi,siang,before,progress,after',
            'pekerjaan' => 'required_if:slot,before,progress,after|nullable|integer',
            'foto'      => 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240',
        ], ['foto.mimes' => 'Gunakan foto JPG, PNG, atau WEBP.', 'foto.uploaded' => 'Foto gagal diunggah, mungkin terlalu besar.', 'foto.max' => 'Foto maksimal 10 MB.']);

        $briefing = in_array($data['slot'], ['pagi', 'siang'], true);
        $target   = $briefing ? $sabtu : $sabtu->pekerjaan()->findOrFail($data['pekerjaan']);
        $kolom    = 'foto_' . $data['slot'];
        $lama     = $target->$kolom;
        $baru     = $request->hasFile('foto') ? $this->foto->simpan($request->file('foto')) : null;

        $target->update([$kolom => $baru]);
        if (!$briefing && $target->jenis_id) {
            $this->sync->pekerjaan($sabtu, $target); // GA Report ikut memakai foto terbaru
        }
        $this->foto->hapusJikaTidakDipakai($lama);

        return response()->json(['url' => self::urlFoto($baru)]);
    }

    public function lihatFoto(Request $request, FileCacheService $cache, string $path)
    {
        return $cache->respond($request, 'local', 'OB_foto/' . $path, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function pdf(FileCacheService $cache, OB_Sabtu $sabtu)
    {
        $sabtu->load(['pekerjaan.lantai', 'pekerjaan.jenis']);
        $sabtu->setRelation('pekerjaan', $sabtu->pekerjaan->where('nama', '!=', '')->values());

        // Foto yang salinan Cloud-nya sudah dihapus diambil dulu dari server Local
        $cache->pastikanSemuaAda($sabtu->semuaFoto()->map(fn ($p) => 'private/' . $p));

        $nama = 'Laporan_Sabtu_' . preg_replace('/[^A-Za-z0-9]+/', '_', $sabtu->area) . '_' . $sabtu->tanggal->format('Y-m-d') . '.pdf';

        // dompdf hanya boleh membaca logo dan foto modul ini
        return Pdf::setOption('chroot', [public_path(), storage_path('app/private/OB_foto')])
            ->loadView('OB_monitoring.OB_sabtu_pdf', ['sabtu' => $sabtu, 'vendor' => \App\Models\OB\OB_Setting::vendor()])->setPaper('a4', 'portrait')->download($nama);
    }

    public static function urlFoto(?string $path): ?string
    {
        return $path ? route('OB_foto.show', substr($path, strlen('OB_foto/'))) : null;
    }

    private function hasilSync(OB_Sabtu $sabtu, string $pesan)
    {
        $gagal = $this->sync->laporan($sabtu);

        return redirect()->route('OB_sabtu.edit', $sabtu)->with(
            $gagal ? 'error' : 'success',
            $gagal ? "{$pesan}, tetapi {$gagal} pekerjaan gagal masuk GA Report. Lihat keterangannya di bawah." : "{$pesan}."
        );
    }

    /** Syarat submit. Return daftar kesalahan per field. */
    private function periksa(OB_Sabtu $sabtu, array $isian): array
    {
        $isian = array_intersect_key($isian, array_flip($sabtu->pekerjaan()->pluck('id')->all()));
        if (!$isian) {
            return ['pekerjaan' => 'Tambahkan minimal satu pekerjaan.'];
        }

        $aturan = $nama = [];
        foreach ($isian as $id => $p) {
            $aturan["$id.nama"] = 'required';
            $nama["$id.nama"]   = 'Nama pekerjaan';
            if (!empty($p['jenis_id'])) { // wajib di GA Report
                $aturan["$id.lokasi"]      = 'required';
                $aturan["$id.jam_mulai"]   = 'required';
                $aturan["$id.jam_selesai"] = "required|after:$id.jam_mulai";
                $nama += ["$id.lokasi" => 'Area', "$id.jam_mulai" => 'Jam mulai', "$id.jam_selesai" => 'Jam selesai'];
            }
        }

        $salah = [];
        foreach (Validator::make($isian, $aturan, ['required' => ':attribute wajib diisi.', 'after' => 'Jam selesai harus setelah jam mulai.'], $nama)->errors()->messages() as $k => $v) {
            $salah['pekerjaan.' . $k] = $v;
        }

        return $salah;
    }

    private function pilihan($pekerjaan): array
    {
        return [
            'lantai' => OB_Lantai::pilihan($pekerjaan->pluck('lantai_id')->all()),
            'jenis'  => OB_Master::pilihan('jenis_khusus', $pekerjaan->pluck('jenis_id')->all()),
        ];
    }

    private function saranNama()
    {
        return OB_Kerjaan::where('aktif', true)->where('frekuensi', '!=', 'senin_jumat')->orderBy('nama')->get(['nama', 'jenis_id'])->unique('nama');
    }
}
