<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Izin;
use App\Models\OB\OB_JamKerja;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Libur;
use App\Models\OB\OB_Penempatan;
use App\Models\OB\OB_Setting;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Jadwal OB (Supervisor): penempatan lantai + shift, cuti / izin (dengan pengganti), hari libur. */
class OB_IzinController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['bulan' => 'nullable|date_format:Y-m', 'tab' => 'nullable|in:penempatan,jam,cuti,libur']);
        $tab   = $request->query('tab', 'penempatan');
        $bulan = Carbon::parse(($request->query('bulan') ?: today()->format('Y-m')) . '-01')->startOfMonth();
        $awal  = $bulan->copy()->startOfWeek(Carbon::MONDAY);
        $akhir = $bulan->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $izin  = OB_Izin::with(['user:id,name', 'pengganti:id,name'])->bersinggungan($awal, $akhir)->orderBy('dari')->get();
        $libur = OB_Libur::dalam($awal, $akhir);

        $hari = collect(CarbonPeriod::create($awal, $akhir))->map(fn ($t) => [
            'tanggal' => $t->copy(),
            'luar'    => !$t->isSameMonth($bulan),
            'libur'   => $libur[$t->toDateString()] ?? null,
            'izin'    => $izin->filter(fn ($i) => $i->berlakuPada($t)),
        ]);

        $daftarOb   = OB_Kerjaan::daftarOb(OB_Penempatan::query()->distinct()->pluck('user_id')->all());
        $penempatan = OB_Penempatan::semua();

        return view('OB_monitoring.OB_izin_index', [
            'tab'        => $tab,
            'penempatan' => $penempatan,
            'tanpaKerjaan' => $tab === 'penempatan' ? OB_Penempatan::tanpaKerjaan($penempatan) : collect(),
            'lantai'     => OB_Lantai::untukShift(),
            'izinHariIni' => OB_Izin::pada(today()),
            'bulan'      => $bulan,
            'hari'       => $hari,
            'izinBulan'  => $izin->filter(fn ($i) => $i->sampai->gte($bulan) && $i->dari->lte($bulan->copy()->endOfMonth()))->values(),
            'daftarOb'   => $daftarOb,
            'liburTahun' => OB_Libur::whereYear('tanggal', $bulan->year)->orderBy('tanggal')->get(),
            'jamKerja'   => OB_JamKerja::withCount('ob')->orderBy('shift')->orderBy('mulai')->orderBy('nama')->get(),
            'jamOb'      => OB_JamKerja::peta(),
            'setting'    => OB_Setting::kpi(),
        ]);
    }

    /** Simpan matriks penempatan untuk OB yang tampil di form (ganti seluruh penempatan mereka). */
    public function penempatan(Request $request)
    {
        $ob     = OB_Kerjaan::daftarOb(OB_Penempatan::query()->distinct()->pluck('user_id')->all())->pluck('id')->all();
        $lantai = OB_Lantai::untukShift()->pluck('id')->all();
        $data   = $request->validate([
            'ob'     => 'required|array',
            'ob.*'   => ['integer', Rule::in($ob)],
            'p'      => 'nullable|array',
            'j'      => 'nullable|array',
        ]);

        // Jam kerja per OB per shift: hanya jam yang shift-nya cocok
        $jamValid = OB_JamKerja::pluck('shift', 'id')->all();
        $jamBaris = [];
        foreach ((array) ($data['j'] ?? []) as $uid => $perShift) {
            if (!in_array((int) $uid, array_map('intval', $data['ob']), true)) {
                continue;
            }
            foreach ((array) $perShift as $sh => $jamId) {
                if ($jamId && ($jamValid[(int) $jamId] ?? null) === $sh) {
                    $jamBaris[] = ['user_id' => (int) $uid, 'shift' => $sh, 'jam_id' => (int) $jamId];
                }
            }
        }

        $baris = [];
        foreach ((array) ($data['p'] ?? []) as $uid => $perLantai) {
            if (!in_array((int) $uid, array_map('intval', $data['ob']), true)) {
                continue;
            }
            foreach ((array) $perLantai as $lid => $shifts) {
                if (!in_array((int) $lid, $lantai, true)) {
                    continue;
                }
                foreach (array_intersect((array) $shifts, array_keys(OB_Kerjaan::SHIFT)) as $sh) {
                    $baris[] = ['user_id' => (int) $uid, 'lantai_id' => (int) $lid, 'shift' => $sh];
                }
            }
        }

        DB::transaction(function () use ($data, $baris, $lantai, $jamBaris) {
            // Lantai nonaktif / khusus Sabtu tidak tampil di form, jadi penempatannya dibiarkan
            OB_Penempatan::whereIn('user_id', $data['ob'])->whereIn('lantai_id', $lantai)->delete();
            if ($baris) {
                OB_Penempatan::insert($baris);
            }
            DB::table('OB_jam_ob')->whereIn('user_id', $data['ob'])->delete();
            if ($jamBaris) {
                DB::table('OB_jam_ob')->insert($jamBaris);
            }
        });
        OB_JamKerja::lupa();

        return redirect()->route('OB_izin.index', ['tab' => 'penempatan'])->with('success', 'Penempatan disimpan.');
    }

    public function store(Request $request)
    {
        $ob   = OB_Kerjaan::daftarOb()->pluck('id');
        $data = $request->validate([
            'user_id'      => ['required', 'integer', Rule::in($ob)],
            'jenis'        => ['required', Rule::in(array_keys(OB_Izin::JENIS))],
            'dari'         => 'required|date_format:Y-m-d',
            'sampai'       => 'required|date_format:Y-m-d|after_or_equal:dari',
            'pengganti_id' => ['nullable', 'integer', 'different:user_id', Rule::in($ob)],
            'keterangan'   => 'nullable|string|max:255',
        ], [
            'user_id.required'       => 'Pilih OB.',
            'sampai.after_or_equal'  => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'pengganti_id.different' => 'Pengganti harus OB lain.',
            'in'                     => 'Pilih akun yang punya akses OB.',
        ]);

        $dari   = Carbon::parse($data['dari']);
        $sampai = Carbon::parse($data['sampai']);
        if ($dari->diffInDays($sampai) > 90) {
            return back()->withInput()->withErrors(['sampai' => 'Maksimal 90 hari sekali catat.']);
        }
        if (OB_Izin::where('user_id', $data['user_id'])->bersinggungan($dari, $sampai)->exists()) {
            return back()->withInput()->withErrors(['dari' => 'OB ini sudah punya catatan cuti/izin yang bertabrakan dengan tanggal itu.']);
        }
        if (!empty($data['pengganti_id']) && OB_Izin::where('user_id', $data['pengganti_id'])->bersinggungan($dari, $sampai)->exists()) {
            return back()->withInput()->withErrors(['pengganti_id' => 'Pengganti juga sedang cuti/izin pada tanggal itu.']);
        }

        OB_Izin::create($data + ['created_by' => Auth::id()]);

        return redirect()->route('OB_izin.index', ['tab' => 'cuti', 'bulan' => $dari->format('Y-m')])->with('success', 'Cuti/izin dicatat.');
    }

    public function destroy(OB_Izin $izin)
    {
        $bulan = $izin->dari->format('Y-m');
        $izin->delete();

        return redirect()->route('OB_izin.index', ['tab' => 'cuti', 'bulan' => $bulan])->with('success', 'Catatan cuti/izin dihapus.');
    }

    public function liburStore(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', Rule::unique('OB_libur', 'tanggal')],
            'nama'    => 'required|string|max:100',
        ], ['tanggal.unique' => 'Tanggal itu sudah ada di daftar libur.', 'nama.required' => 'Isi nama hari libur.']);

        OB_Libur::create($data);

        return redirect()->route('OB_izin.index', ['tab' => 'libur', 'bulan' => substr($data['tanggal'], 0, 7)])->with('success', 'Hari libur ditambahkan.');
    }

    public function liburDestroy(string $tanggal)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal), 404);
        OB_Libur::whereDate('tanggal', $tanggal)->delete();

        return redirect()->route('OB_izin.index', ['tab' => 'libur', 'bulan' => substr($tanggal, 0, 7)])->with('success', 'Hari libur dihapus.');
    }

    // ---------------- Jam kerja ----------------

    /** Jam bawaan untuk OB yang belum dipilihkan jam kerja, dan akhir lembur shift Siang. */
    public function jamBawaan(Request $request)
    {
        $data = $request->validate([
            'jam_pagi_mulai'  => 'required|date_format:H:i',
            'jam_siang_mulai' => 'required|date_format:H:i|after:jam_pagi_mulai',
            'jam_pagi_batas'  => 'nullable|date_format:H:i',
            'jam_siang_batas' => 'nullable|date_format:H:i',
            'jam_siang_akhir' => 'required|date_format:H:i',
        ], [
            'jam_siang_mulai.after' => 'Jam mulai shift Siang harus setelah jam mulai shift Pagi.',
        ]);
        if ($data['jam_siang_akhir'] > $data['jam_pagi_mulai']) {
            return back()->withInput()->withErrors(['jam_siang_akhir' => 'Akhir lembur shift Siang tidak boleh melewati jam mulai shift Pagi.']);
        }
        $pagiPaling = OB_JamKerja::where('shift', 'pagi')->min('mulai');
        if ($pagiPaling && $data['jam_siang_akhir'] > $pagiPaling) {
            return back()->withInput()->withErrors(['jam_siang_akhir' => "Akhir lembur shift Siang tidak boleh melewati jam masuk Pagi paling awal ($pagiPaling)."]);
        }
        OB_Setting::simpanKpi($data);

        return redirect()->route('OB_izin.index', ['tab' => 'jam'])->with('success', 'Jam bawaan disimpan.');
    }

    public function jamStore(Request $request)
    {
        OB_JamKerja::create($this->dataJam($request));

        return redirect()->route('OB_izin.index', ['tab' => 'jam'])->with('success', 'Jam kerja ditambahkan. Pilihkan untuk OB di tab Penempatan.');
    }

    public function jamUpdate(Request $request, OB_JamKerja $jam)
    {
        $data = $this->dataJam($request, $jam);
        if ($data['shift'] !== $jam->shift && $jam->ob()->exists()) {
            return back()->withInput()->withErrors(['shift' => 'Jam kerja ini sedang dipakai OB, jadi kelompok shift-nya tidak bisa diganti.']);
        }
        $jam->update($data);

        return redirect()->route('OB_izin.index', ['tab' => 'jam'])->with('success', "Jam kerja {$jam->nama} disimpan.");
    }

    /** OB yang memakai jam ini kembali ke jam bawaan. */
    public function jamDestroy(OB_JamKerja $jam)
    {
        $jam->delete();

        return redirect()->route('OB_izin.index', ['tab' => 'jam'])->with('success', "Jam kerja {$jam->nama} dihapus. OB yang memakainya kembali ke jam bawaan.");
    }

    private function dataJam(Request $request, ?OB_JamKerja $jam = null): array
    {
        $data = $request->validate([
            'nama'    => ['required', 'string', 'max:50', Rule::unique('OB_jam_kerja', 'nama')->ignore($jam?->id)],
            'shift'   => ['required', Rule::in(array_keys(OB_Kerjaan::SHIFT))],
            'mulai'   => 'required|date_format:H:i',
            'selesai' => 'required|date_format:H:i|different:mulai',
            'batas'   => 'nullable|date_format:H:i',
        ], [
            'nama.unique'       => 'Nama jam kerja sudah dipakai.',
            'selesai.different' => 'Jam selesai harus berbeda dari jam mulai.',
        ], ['nama' => 'nama', 'mulai' => 'jam mulai', 'selesai' => 'jam selesai', 'batas' => 'batas kirim']);

        if ($data['shift'] === 'pagi' && $data['mulai'] < OB_Setting::jamAkhirSiang()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'mulai' => 'Jam masuk Pagi tidak boleh sebelum akhir lembur shift Siang (' . OB_Setting::jamAkhirSiang() . '), karena sebelum jam itu tanggal kerja masih dihitung hari kemarin.',
            ]);
        }
        $akhir = OB_Setting::jamAkhirSiang();
        if ($data['shift'] === 'pagi' && $data['selesai'] < $data['mulai']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['selesai' => 'Jam kerja Pagi harus selesai di hari yang sama. Jam kerja yang lewat tengah malam masuk kelompok Siang.']);
        }
        if ($data['shift'] === 'siang' && $data['selesai'] < $data['mulai'] && $data['selesai'] > $akhir) {
            throw \Illuminate\Validation\ValidationException::withMessages(['selesai' => "Jam kerja Siang yang lewat tengah malam paling lambat selesai pukul $akhir (akhir lembur shift Siang). Ubah akhir lembur di Jam bawaan bila perlu."]);
        }
        $data['batas'] = ($data['batas'] ?? null) ?: null;

        return $data;
    }
}
