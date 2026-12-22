<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Master;
use App\Models\OB\OB_Setting;
use App\Models\Work\WorkReportCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Data master (Superadmin OB): lantai, kategori, metode, alasan, area, jenis khusus, tujuan GA Report, pengaturan KPI. */
class OB_MasterController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab');
        $tab = is_string($tab) && (in_array($tab, ['ga', 'kpi'], true) || isset($this->semuaJenis()[$tab])) ? $tab : 'lantai';

        return view('OB_monitoring.OB_master_index', [
            'tab'        => $tab,
            'jenis'      => $this->semuaJenis(),
            'data'       => match ($tab) {
                'ga', 'kpi' => collect(),
                'lantai' => OB_Lantai::orderBy('urutan')->orderBy('nomor')->get(),
                default  => OB_Master::where('jenis', $tab)->orderBy('urutan')->orderBy('nama')->get(),
            },
            'kategoriGa' => $tab === 'ga' ? WorkReportCategory::where('input_angka', false)->orderBy('name')->get() : collect(),
            'gaDipilih'  => OB_Setting::gaKategoriId(),
            'kpi'        => OB_Setting::kpi(),
        ]);
    }

    public function store(Request $request)
    {
        $jenis = $request->validate(['jenis' => ['required', Rule::in(array_keys($this->semuaJenis()))]])['jenis'];
        $data  = $this->data($request, $jenis);

        $jenis === 'lantai' ? OB_Lantai::create($data) : OB_Master::create($data + ['jenis' => $jenis]);

        return $this->selesai($jenis, 'Data ditambahkan.');
    }

    public function update(Request $request, string $jenis, int $id)
    {
        $baris = $this->cari($jenis, $id);
        $baris->update($this->data($request, $jenis, $id) + ['aktif' => $request->boolean('aktif')]);

        return $this->selesai($jenis, 'Data diperbarui.');
    }

    public function destroy(string $jenis, int $id)
    {
        try {
            $this->cari($jenis, $id)->delete();
        } catch (QueryException $e) {
            return $this->selesai($jenis, 'Masih dipakai, jadi tidak bisa dihapus. Nonaktifkan saja.', 'error');
        }

        return $this->selesai($jenis, 'Data dihapus.');
    }

    public function gaKategori(Request $request)
    {
        $data = $request->validate([
            'kategori' => ['required', Rule::exists('work_report_categories', 'id')->where('input_angka', 0)],
        ], ['kategori.required' => 'Pilih kategori GA Report.']);
        OB_Setting::updateOrCreate(['kunci' => 'ga_category_id'], ['nilai' => $data['kategori']]);

        return $this->selesai('ga', 'Tujuan GA Report disimpan.');
    }

    /** Bobot & target KPI, hari kerja, jam shift. */
    public function kpi(Request $request)
    {
        $jam   = ['nullable', 'date_format:H:i'];
        $bobot = 'required|integer|min:0|max:100';
        $data  = $request->validate([
            'kpi_bobot_kepatuhan' => $bobot, 'kpi_bobot_selesai' => $bobot, 'kpi_bobot_waktu' => $bobot, 'kpi_bobot_sabtu' => $bobot,
            'kpi_target'      => 'required|integer|min:1|max:100',
            'kpi_cukup'       => 'required|integer|min:0|lte:kpi_target',
            'kpi_hari'        => 'required|array|min:1',
            'kpi_hari.*'      => 'integer|between:1,7',
            'jam_pagi_mulai'  => 'required|date_format:H:i',
            'jam_siang_mulai' => 'required|date_format:H:i|after:jam_pagi_mulai',
            'jam_pagi_batas'  => $jam,
            'jam_siang_batas' => $jam,
            'jam_siang_akhir' => 'required|date_format:H:i',
        ], [
            'kpi_cukup.lte'         => 'Batas "perlu perhatian" tidak boleh lebih tinggi dari target.',
            'kpi_hari.required'     => 'Pilih minimal satu hari kerja.',
            'jam_siang_mulai.after' => 'Jam mulai shift Siang harus setelah jam mulai shift Pagi.',
        ]);

        if (!array_sum(array_map('intval', array_intersect_key($data, array_flip(['kpi_bobot_kepatuhan', 'kpi_bobot_selesai', 'kpi_bobot_waktu', 'kpi_bobot_sabtu']))))) {
            return back()->withInput()->withErrors(['kpi_bobot_selesai' => 'Minimal satu indikator harus punya bobot.']);
        }

        if ($data['jam_siang_akhir'] > $data['jam_pagi_mulai']) {
            return back()->withInput()->withErrors(['jam_siang_akhir' => 'Akhir lembur shift Siang tidak boleh melewati jam mulai shift Pagi.']);
        }

        $hari = array_values(array_unique(array_map('intval', $data['kpi_hari'])));
        sort($hari);
        $data['kpi_hari'] = implode(',', $hari);
        OB_Setting::simpanKpi($data);

        return $this->selesai('kpi', 'Pengaturan KPI disimpan.');
    }

    private function semuaJenis(): array
    {
        return ['lantai' => 'Lantai'] + OB_Master::JENIS;
    }

    private function cari(string $jenis, int $id)
    {
        return $jenis === 'lantai' ? OB_Lantai::findOrFail($id) : OB_Master::where('jenis', $jenis)->findOrFail($id);
    }

    private function data(Request $request, string $jenis, ?int $id = null): array
    {
        $lantai = $jenis === 'lantai';
        $unik   = $lantai
            ? Rule::unique('OB_lantai', 'nomor')->ignore($id)
            : Rule::unique('OB_master', 'nama')->where('jenis', $jenis)->ignore($id);

        $data = $request->validate([
            'nama'   => ['required', 'string', $lantai ? 'max:20' : 'max:100', $unik],
            'urutan' => 'nullable|integer|min:0|max:9999',
        ], ['nama.unique' => 'Sudah ada di daftar.', 'nama.required' => 'Nama wajib diisi.']);

        $hasil = [$lantai ? 'nomor' : 'nama' => trim($data['nama']), 'urutan' => $data['urutan'] ?? (int) (is_numeric($data['nama']) ? $data['nama'] : 0)];
        if ($jenis === 'alasan') {
            $hasil['sifat'] = $request->validate(['sifat' => ['nullable', Rule::in(array_keys(OB_Master::SIFAT))]])['sifat'] ?? 'kurangi';
        }

        return $lantai ? $hasil + ['untuk_shift' => $request->boolean('untuk_shift')] : $hasil;
    }

    private function selesai(string $tab, string $pesan, string $tipe = 'success')
    {
        return redirect()->route('OB_master.index', ['tab' => $tab])->with($tipe, $pesan);
    }
}
