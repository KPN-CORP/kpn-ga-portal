<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Master;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Form 4: Master & Setting Kerjaan (Supervisor). */
class OB_KerjaanController extends Controller
{
    public function index(Request $request)
    {
        $lantai   = OB_Lantai::pilihan();
        $lantaiId = (int) $request->query('lantai');

        $kerjaan = OB_Kerjaan::with(['lantai', 'kategori', 'metode', 'jenis'])
            ->when($lantaiId, fn ($q) => $q->whereHas('lantai', fn ($l) => $l->where('OB_lantai.id', $lantaiId)))
            ->orderByDesc('aktif')->orderBy('nama')->get();

        return view('OB_monitoring.OB_kerjaan_index', compact('lantai', 'lantaiId', 'kerjaan'));
    }

    public function create(Request $request)
    {
        return $this->form(new OB_Kerjaan(['shift' => 'keduanya', 'frekuensi' => 'harian', 'aktif' => true]), [(int) $request->query('lantai')]);
    }

    public function edit(OB_Kerjaan $kerjaan)
    {
        return $this->form($kerjaan, $kerjaan->lantai->pluck('id')->all());
    }

    public function store(Request $request)
    {
        return $this->simpan($request, new OB_Kerjaan(['created_by' => Auth::id()]));
    }

    public function update(Request $request, OB_Kerjaan $kerjaan)
    {
        return $this->simpan($request, $kerjaan);
    }

    public function aktif(OB_Kerjaan $kerjaan)
    {
        $kerjaan->update(['aktif' => !$kerjaan->aktif]);

        return back()->with('success', '"' . $kerjaan->nama . '" ' . ($kerjaan->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(OB_Kerjaan $kerjaan)
    {
        $kerjaan->delete(); // riwayat Laporan Shift menyimpan salinan nama kerjaan

        return redirect()->route('OB_kerjaan.index')->with('success', 'Kerjaan dihapus.');
    }

    /** Salin dari lantai lain: kerjaan aktif di lantai asal ikut berlaku di lantai tujuan. */
    public function salin(Request $request)
    {
        $data = $request->validate([
            'dari' => 'required|integer|exists:OB_lantai,id',
            'ke'   => 'required|integer|different:dari|exists:OB_lantai,id',
        ], ['ke.different' => 'Lantai tujuan harus berbeda dari lantai asal.', 'required' => 'Pilih lantai asal dan tujuan.']);

        $ids  = OB_Lantai::find($data['dari'])->kerjaan()->where('aktif', true)->pluck('OB_kerjaan.id');
        $baru = OB_Lantai::find($data['ke'])->kerjaan()->syncWithoutDetaching($ids)['attached'];

        return redirect()->route('OB_kerjaan.index', ['lantai' => $data['ke']])
            ->with('success', count($baru) . ' kerjaan disalin.');
    }

    private function form(OB_Kerjaan $kerjaan, array $dipilih)
    {
        return view('OB_monitoring.OB_kerjaan_form', [
            'kerjaan'  => $kerjaan,
            'dipilih'  => $dipilih,
            'lantai'   => OB_Lantai::pilihan($dipilih),
            'kategori' => OB_Master::pilihan('kategori', [$kerjaan->kategori_id]),
            'metode'   => OB_Master::pilihan('metode', [$kerjaan->metode_id]),
            'jenis'    => OB_Master::pilihan('jenis_khusus', [$kerjaan->jenis_id]),
        ]);
    }

    private function simpan(Request $request, OB_Kerjaan $kerjaan)
    {
        $master = fn (string $jenis) => ['nullable', 'integer', Rule::exists('OB_master', 'id')->where('jenis', $jenis)];

        $data = $request->validate([
            'nama'        => 'required|string|max:150',
            'kategori_id' => $master('kategori'),
            'metode_id'   => $master('metode'),
            'jenis_id'    => $master('jenis_khusus'),
            'shift'       => 'required|in:pagi,siang,keduanya',
            'frekuensi'   => 'required|in:harian,mingguan',
            'lantai'      => 'required|array|min:1',
            'lantai.*'    => 'integer|exists:OB_lantai,id',
        ], ['nama.required' => 'Nama kerjaan wajib diisi.', 'lantai.required' => 'Pilih minimal satu lantai.']);

        $lantai = $data['lantai'];
        unset($data['lantai']);

        DB::transaction(function () use ($kerjaan, $data, $lantai, $request) {
            $kerjaan->fill($data + ['aktif' => $request->boolean('aktif')])->save();
            $kerjaan->lantai()->sync($lantai);
        });

        // "Simpan & tambah lagi" mempercepat input banyak kerjaan di lantai yang sama
        return $request->has('lagi')
            ? redirect()->route('OB_kerjaan.create', ['lantai' => $lantai[0]])->with('success', 'Kerjaan disimpan. Silakan tambah lagi.')
            : redirect()->route('OB_kerjaan.index', ['lantai' => $lantai[0]])->with('success', 'Kerjaan disimpan.');
    }
}
