<?php

namespace App\Http\Controllers\KN;

use App\Http\Controllers\Controller;
use App\Models\BisnisUnit;
use App\Models\KN\KN_Draf;
use App\Services\KN\KN_GambarService;
use App\Support\KN\KN_Akses;
use App\Support\KN\KN_Desain;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Draf kartu per BU: data & gambar, lalu field buatan admin. */
class KN_DrafController extends Controller
{
    public function index(Request $request)
    {
        $draf = KN_Draf::with('bu')->whereIn('bisnis_unit_id', KN_Akses::buAdmin($request->user()))
            ->orderByRaw("FIELD(status,'aktif','draf','nonaktif')")->orderBy('nama')->get()->groupBy(fn ($d) => $d->bu?->nama_bisnis_unit ?? '-')->sortKeys();

        return view('KN_kartunama.KN_draf_index', compact('draf'));
    }

    public function create(Request $request)
    {
        return view('KN_kartunama.KN_draf_form', ['draf' => new KN_Draf(['lebar_mm' => 90, 'tinggi_mm' => 55]), 'unit' => $this->unit($request)]);
    }

    public function store(Request $request, KN_GambarService $gambar)
    {
        $data = $this->validasi($request);
        $draf = KN_Draf::create($data + $this->gambar($request, $gambar) + [
            'status' => 'draf', 'fields' => [], 'versi' => 1, 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('KN_draf.edit', $draf->id)->with('success', 'Draf tersimpan. Sekarang buat field dan atur posisinya.');
    }

    public function edit(Request $request, KN_Draf $draf)
    {
        $this->izin($request, $draf);

        return view('KN_kartunama.KN_draf_form', [
            'draf'  => $draf,
            'unit'  => $this->unit($request),
            'kartu' => KN_Desain::layar($draf->salinan(), [], fn ($k) => route('KN_berkas.draf', [$draf->id, $k]) . '?v=' . $draf->versi),
        ]);
    }

    public function update(Request $request, KN_Draf $draf, KN_GambarService $gambar)
    {
        $this->izin($request, $draf);
        $this->ubah($request, $draf, $this->validasi($request, $draf) + $this->gambar($request, $gambar));

        return redirect()->route('KN_draf.edit', $draf->id)->with('success', 'Draf diperbarui. Pengajuan lama tidak berubah.');
    }

    public function field(Request $request, KN_Draf $draf)
    {
        $this->izin($request, $draf);
        $fields = KN_Desain::bersihkan(json_decode((string) $request->input('fields'), true));
        if (!$fields && $draf->status === 'aktif') {
            return back()->with('error', 'Draf aktif harus punya minimal satu field. Nonaktifkan dulu drafnya.');
        }
        $this->ubah($request, $draf, ['fields' => $fields]);

        return redirect()->route('KN_draf.edit', $draf->id)->with('success', 'Field dan posisinya tersimpan.');
    }

    public function status(Request $request, KN_Draf $draf)
    {
        $this->izin($request, $draf);
        $status = $request->validate(['status' => 'required|in:aktif,nonaktif'])['status'];
        if ($status === 'aktif' && $draf->kekurangan()) {
            return back()->with('error', 'Belum bisa diaktifkan. Lengkapi: ' . implode(', ', $draf->kekurangan()) . '.');
        }
        $draf->update(['status' => $status, 'updated_by' => $request->user()->id]);

        return back()->with('success', $status === 'aktif' ? 'Draf aktif dan bisa dipilih pemohon.' : 'Draf dinonaktifkan.');
    }

    /** versi naik supaya formulir pemohon yang sedang terbuka dengan draf lama tidak ikut terkirim. */
    private function ubah(Request $request, KN_Draf $draf, array $data): void
    {
        $draf->update($data + ['versi' => $draf->versi + 1, 'updated_by' => $request->user()->id]);
    }

    private function validasi(Request $request, ?KN_Draf $draf = null): array
    {
        $gambar = array_fill_keys(array_keys(KN_Draf::GAMBAR), ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:10240']);
        $data   = $request->validate([
            'bisnis_unit_id' => ['required', 'integer', Rule::in(KN_Akses::buAdmin($request->user()))],
            'nama'           => ['required', 'string', 'max:80', Rule::unique('KN_draf')->where('bisnis_unit_id', (int) $request->input('bisnis_unit_id'))->ignore($draf?->id)],
            'keterangan'     => 'nullable|string|max:200',
            'lebar_mm'       => 'required|numeric|between:40,120',
            'tinggi_mm'      => 'required|numeric|between:30,120',
        ] + $gambar, [
            'nama.unique' => 'BU ini sudah punya draf dengan nama itu.', 'mimes' => ':attribute harus PNG atau JPG.', 'max.file' => ':attribute maksimal 10 MB.',
        ], KN_Draf::GAMBAR + ['nama' => 'Nama draf', 'bisnis_unit_id' => 'Bisnis unit', 'lebar_mm' => 'Lebar', 'tinggi_mm' => 'Tinggi']);

        return array_diff_key($data, KN_Draf::GAMBAR);
    }

    private function gambar(Request $request, KN_GambarService $gambar): array
    {
        $hasil = [];
        foreach (array_keys(KN_Draf::GAMBAR) as $kolom) {
            if ($request->hasFile($kolom)) {
                $hasil[$kolom] = $gambar->simpan($request->file($kolom), $kolom);
            }
        }

        return $hasil;
    }

    private function unit(Request $request)
    {
        return BisnisUnit::whereIn('id_bisnis_unit', KN_Akses::buAdmin($request->user()))->orderBy('nama_bisnis_unit')->pluck('nama_bisnis_unit', 'id_bisnis_unit');
    }

    private function izin(Request $request, KN_Draf $draf): void
    {
        abort_unless(KN_Akses::kelolaBu($request->user(), $draf->bisnis_unit_id), 403, 'Draf ini milik BU lain.');
    }
}
