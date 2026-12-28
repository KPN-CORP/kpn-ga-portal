<?php

namespace App\Http\Controllers\KN;

use App\Http\Controllers\Controller;
use App\Models\KN\KN_Draf;
use App\Models\KN\KN_Pengajuan;
use App\Models\User;
use App\Services\KN\KN_AlurService;
use App\Services\KN\KN_GambarService;
use App\Services\KN\KN_PdfService;
use App\Support\KN\KN_Akses;
use App\Support\KN\KN_Desain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Sisi pemohon: pilih draf, isi data, kirim, revisi, batal, terima. */
class KN_PengajuanController extends Controller
{
    public function __construct(private KN_AlurService $alur)
    {
    }

    /** Pintu masuk dari dashboard: arahkan ke pekerjaan yang paling mungkin dicari. */
    public function beranda(Request $request)
    {
        $user = $request->user();
        if (KN_Pengajuan::where('approver_id', $user->id)->where('status', 'menunggu_l1')->exists()) {
            return redirect()->route('KN_approval.index');
        }

        return redirect()->route(match (true) {
            KN_Akses::admin($user)   => 'KN_proses.index',
            KN_Akses::pemohon($user) => 'KN_pengajuan.index',
            default                  => 'KN_approval.index',
        });
    }

    public function index(Request $request)
    {
        $daftar = KN_Pengajuan::where('user_id', $request->user()->id)->with('approver:id,name')->latest('id')->paginate(20);

        return view('KN_kartunama.KN_pengajuan_index', compact('daftar'));
    }

    public function pilih(Request $request)
    {
        $user = $request->user();
        $bu   = KN_Akses::buPemohon($user);
        $draf = KN_Draf::with('bu')->where('status', 'aktif')->whereIn('bisnis_unit_id', $bu)->orderBy('nama')->get();

        return view('KN_kartunama.KN_pengajuan_pilih', ['draf' => $draf, 'atasan' => KN_Akses::atasan($user), 'adaBu' => (bool) $bu]);
    }

    public function create(Request $request, KN_Draf $draf)
    {
        $user = $request->user();
        $this->bolehPakai($user, $draf);

        $atasan = KN_Akses::atasan($user);
        if (!$atasan) {
            return redirect()->route('KN_pengajuan.pilih');
        }

        return view('KN_kartunama.KN_pengajuan_form', [
            'desain' => $draf->salinan(),
            'isi'    => KN_Desain::isiAwal($draf->fields, $user),
            'url'    => fn (string $kunci) => route('KN_berkas.draf', [$draf->id, $kunci]),
            'aksi'   => route('KN_pengajuan.store', $draf->id),
            'versi'  => $draf->versi,
            'atasan' => $atasan,
            'p'      => null,
        ]);
    }

    public function store(Request $request, KN_Draf $draf)
    {
        $user = $request->user();
        $this->bolehPakai($user, $draf);
        if ((int) $request->input('versi') !== $draf->versi) {
            return redirect()->route('KN_pengajuan.create', $draf->id)->with('error', 'Draf ini baru saja diubah admin. Periksa lagi isiannya.');
        }

        $atasan = $this->atasan($user);
        $desain = $draf->salinan();
        $data   = $this->isian($request, $desain, []);

        $p = DB::transaction(function () use ($user, $draf, $desain, $data, $atasan) {
            $p = KN_Pengajuan::create($data + [
                'user_id' => $user->id, 'bisnis_unit_id' => $draf->bisnis_unit_id, 'draf_id' => $draf->id,
                'desain' => $desain, 'status' => 'menunggu_l1', 'approver_id' => $atasan->id, 'status_at' => now(),
            ]);
            $this->alur->catat($p, $user, 'Diajukan');
            KN_Akses::tampilkanMenu($atasan);

            return $p;
        });

        return redirect()->route('KN_pengajuan.show', $p->id)->with('success', 'Pengajuan terkirim. Menunggu persetujuan ' . $atasan->name . '.');
    }

    public function edit(Request $request, KN_Pengajuan $pengajuan)
    {
        $this->milik($request->user(), $pengajuan);
        abort_unless($pengajuan->status === 'revisi', 404);

        return view('KN_kartunama.KN_pengajuan_form', [
            'desain' => $pengajuan->desain,
            'isi'    => $pengajuan->isi,
            'url'    => fn (string $kunci) => route('KN_berkas.pengajuan', [$pengajuan->id, $kunci]),
            'aksi'   => route('KN_pengajuan.update', $pengajuan->id),
            'versi'  => null,
            'atasan' => KN_Akses::atasan($request->user()),
            'p'      => $pengajuan,
        ]);
    }

    public function update(Request $request, KN_Pengajuan $pengajuan)
    {
        $user = $request->user();
        $this->milik($user, $pengajuan);
        $atasan = $this->atasan($user);
        $data   = $this->isian($request, $pengajuan->desain, $pengajuan->isi);

        $this->alur->pindah($pengajuan, $user, ['revisi'], 'menunggu_l1', 'Diperbaiki dan dikirim ulang', null,
            $data + ['approver_id' => $atasan->id, 'alasan' => null]);
        KN_Akses::tampilkanMenu($atasan);

        return redirect()->route('KN_pengajuan.show', $pengajuan->id)->with('success', 'Perbaikan terkirim. Menunggu persetujuan ' . $atasan->name . '.');
    }

    public function show(Request $request, KN_Pengajuan $pengajuan)
    {
        $user = $request->user();
        abort_unless(KN_Akses::lihatPengajuan($user, $pengajuan), 403);
        $pengajuan->load('pemohon:id,name,email', 'approver:id,name', 'bu', 'riwayat.user:id,name');

        return view('KN_kartunama.KN_pengajuan_show', [
            'p'       => $pengajuan,
            'kartu'   => KN_Desain::layar($pengajuan->desain, $pengajuan->isi, fn ($k) => route('KN_berkas.pengajuan', [$pengajuan->id, $k])),
            'pemilik' => $pengajuan->user_id === $user->id,
            'atasan'  => $pengajuan->approver_id === $user->id,
            'admin'   => KN_Akses::kelolaBu($user, $pengajuan->bisnis_unit_id),
        ]);
    }

    public function batal(Request $request, KN_Pengajuan $pengajuan)
    {
        $this->milik($request->user(), $pengajuan);
        $this->alur->pindah($pengajuan, $request->user(), ['menunggu_l1', 'menunggu_admin', 'revisi'], 'batal', 'Dibatalkan pemohon');

        return redirect()->route('KN_pengajuan.show', $pengajuan->id)->with('success', 'Pengajuan dibatalkan.');
    }

    public function terima(Request $request, KN_Pengajuan $pengajuan)
    {
        $this->milik($request->user(), $pengajuan);
        $this->alur->pindah($pengajuan, $request->user(), ['siap'], 'selesai', 'Kartu diterima');

        return redirect()->route('KN_pengajuan.show', $pengajuan->id)->with('success', 'Terima kasih, kartu sudah dicatat diterima.');
    }

    /** Pratinjau QR kontak saat mengetik. Tidak menyimpan apa pun. */
    public function qr(Request $request)
    {
        $data = $request->validate([
            'kontak'     => 'required|array|max:' . KN_Desain::MAKS_FIELD,
            'kontak.*'   => 'array:k,v',
            'kontak.*.k' => 'required|in:FN,TITLE,ORG,TEL,EMAIL,URL,ADR',
            'kontak.*.v' => 'nullable|string|max:80',
        ]);
        $fields = $isi = [];
        foreach (array_values($data['kontak']) as $i => $k) {
            $fields[]     = ['id' => 'f' . $i, 'jenis' => 'teks', 'kontak' => $k['k']];
            $isi['f' . $i] = $k['v'] ?? '';
        }
        $v = KN_Desain::vcard($fields, $isi);

        return response()->json(['gambar' => $v ? 'data:image/svg+xml;base64,' . base64_encode(KN_Desain::qr($v)) : null]);
    }

    /** Validasi isian sesuai field buatan admin. */
    private function isian(Request $request, array $desain, array $lama): array
    {
        $aturan = ['jumlah' => 'required|integer|min:1|max:5000', 'catatan' => 'nullable|string|max:500'];
        $nama   = ['jumlah' => 'Jumlah', 'catatan' => 'Catatan'];
        foreach ($desain['fields'] as $f) {
            $kunci  = 'isi.' . $f['id'];
            $wajib  = $f['wajib'] && !($f['jenis'] === 'gambar' && !empty($lama[$f['id']])) ? 'required' : 'nullable';
            $aturan[$kunci] = match ($f['jenis']) {
                'teks'   => [$wajib, 'string', 'max:80', $f['kontak'] === 'EMAIL' ? 'email' : 'string'],
                'gambar' => [$wajib, 'file', 'mimes:png,jpg,jpeg', 'max:4096'],
                'qr'     => ['nullable', 'boolean'],
            };
            $nama[$kunci] = $f['label'];
        }
        $request->validate($aturan, [
            'required' => ':attribute wajib diisi.', 'max.string' => ':attribute terlalu panjang.', 'max.file' => ':attribute maksimal 4 MB.',
            'email' => ':attribute bukan alamat email yang benar.', 'mimes' => ':attribute harus PNG atau JPG.',
            'integer' => ':attribute harus angka.', 'min.numeric' => ':attribute minimal :min.', 'max.numeric' => ':attribute maksimal :max.',
        ], $nama);

        $isi = [];
        foreach ($desain['fields'] as $f) {
            $id = $f['id'];
            if ($f['jenis'] === 'teks') {
                $isi[$id] = trim((string) $request->input("isi.$id"));
            } elseif ($f['jenis'] === 'qr') {
                $isi[$id] = $request->boolean("isi.$id") ? 1 : 0;
            }
        }

        $panjang = app(KN_PdfService::class)->tidakMuat($desain, $isi);
        if ($panjang) {
            throw ValidationException::withMessages(collect($panjang)
                ->mapWithKeys(fn ($label, $id) => ["isi.$id" => "$label terlalu panjang untuk tempatnya di kartu. Singkat isinya."])->all());
        }
        if (collect($desain['fields'])->contains(fn ($f) => $f['jenis'] === 'qr' && $isi[$f['id']]) && !KN_Desain::vcard($desain['fields'], $isi)) {
            throw ValidationException::withMessages(['isi' => 'QR kontak butuh nama. Isi namanya, atau matikan QR.']);
        }

        // Gambar disimpan terakhir, setelah semua isian lain lolos
        foreach ($desain['fields'] as $f) {
            if ($f['jenis'] === 'gambar') {
                $id   = $f['id'];
                $file = $request->file("isi.$id");
                $isi[$id] = $file ? app(KN_GambarService::class)->simpan($file, "isi.$id", 1500)
                    : ($request->boolean("hapus.$id") && !$f['wajib'] ? null : ($lama[$id] ?? null));
            }
        }

        return ['isi' => $isi, 'jumlah' => (int) $request->input('jumlah'), 'catatan' => $request->input('catatan')];
    }

    private function atasan(User $user): User
    {
        return KN_Akses::atasan($user)
            ?? throw ValidationException::withMessages(['error' => 'Atasan Anda belum terdaftar di sistem. Hubungi admin GA supaya atasannya diatur dulu.']);
    }

    private function bolehPakai(User $user, KN_Draf $draf): void
    {
        abort_unless($draf->status === 'aktif' && in_array($draf->bisnis_unit_id, KN_Akses::buPemohon($user), true), 403, 'Draf ini tidak tersedia untuk Anda.');
    }

    private function milik(User $user, KN_Pengajuan $p): void
    {
        abort_unless($p->user_id === $user->id, 403);
    }
}
