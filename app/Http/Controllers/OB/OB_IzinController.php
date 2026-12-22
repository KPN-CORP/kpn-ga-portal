<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Izin;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Libur;
use App\Models\OB\OB_Penempatan;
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
        $request->validate(['bulan' => 'nullable|date_format:Y-m', 'tab' => 'nullable|in:penempatan,cuti,libur']);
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
            'lantai'     => OB_Lantai::untukShift(),
            'izinHariIni' => OB_Izin::pada(today()),
            'bulan'      => $bulan,
            'hari'       => $hari,
            'izinBulan'  => $izin->filter(fn ($i) => $i->sampai->gte($bulan) && $i->dari->lte($bulan->copy()->endOfMonth()))->values(),
            'daftarOb'   => $daftarOb,
            'liburTahun' => OB_Libur::whereYear('tanggal', $bulan->year)->orderBy('tanggal')->get(),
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
        ]);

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

        DB::transaction(function () use ($data, $baris, $lantai) {
            // Lantai nonaktif / khusus Sabtu tidak tampil di form, jadi penempatannya dibiarkan
            OB_Penempatan::whereIn('user_id', $data['ob'])->whereIn('lantai_id', $lantai)->delete();
            if ($baris) {
                OB_Penempatan::insert($baris);
            }
        });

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
}
