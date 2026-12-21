<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Master;
use App\Models\OB\OB_Shift;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Form 1: Laporan Shift (OB). Satu laporan per tanggal + shift + lantai; setelah dikirim terkunci. */
class OB_ShiftController extends Controller
{
    public function index(Request $request)
    {
        $shift = $request->query('shift');
        if (!is_string($shift) || !isset(OB_Kerjaan::SHIFT[$shift])) {
            $shift = now()->hour < 14 ? 'pagi' : 'siang';
        }

        $lantai   = OB_Lantai::untukShift();
        $terkirim = OB_Shift::with('user')->whereDate('tanggal', today())->where('shift', $shift)->get()->keyBy('lantai_id');

        return view('OB_monitoring.OB_shift_index', compact('shift', 'lantai', 'terkirim'));
    }

    public function isi(Request $request)
    {
        [$shift, $lantai] = $this->pilihan($request);

        $laporan = $this->laporan($shift, $lantai);
        $kerjaan = $laporan ? collect() : $this->kerjaan($shift, $lantai);
        $alasan  = OB_Master::pilihan('alasan');

        return view('OB_monitoring.OB_shift_isi', compact('shift', 'lantai', 'laporan', 'kerjaan', 'alasan'));
    }

    public function store(Request $request)
    {
        [$shift, $lantai] = $this->pilihan($request);
        $kembali = redirect()->route('OB_shift.isi', ['shift' => $shift, 'lantai' => $lantai->id]);

        // Halaman dibuka kemarin lalu dikirim hari ini: jangan tercatat di tanggal yang salah
        if ($request->input('tanggal') !== today()->toDateString()) {
            return $kembali->with('error', 'Tanggal sudah berganti. Periksa lagi daftar kerjaan hari ini.');
        }

        $request->validate([
            'selesai'  => 'nullable|array',
            'alasan'   => 'nullable|array',
            'alasan.*' => ['nullable', 'string', Rule::in(OB_Master::pilihan('alasan')->pluck('nama'))],
        ], ['alasan.*.in' => 'Alasan tidak dikenal. Pilih dari daftar.']);

        // Daftar kerjaan diambil dari server, bukan dari form
        $kerjaan = $this->kerjaan($shift, $lantai);
        if ($kerjaan->isEmpty()) {
            return $kembali->with('error', 'Belum ada kerjaan untuk lantai dan shift ini.');
        }

        $baris = $salah = [];
        foreach ($kerjaan as $k) {
            $selesai = $request->boolean('selesai.' . $k->id);
            $alasan  = $selesai ? null : $request->input('alasan.' . $k->id);
            if (!$selesai && !$alasan) {
                $salah['alasan.' . $k->id] = 'Pilih alasan: ' . $k->nama;
            }
            $baris[] = ['kerjaan_id' => $k->id, 'nama_kerjaan' => $k->nama, 'selesai' => $selesai, 'alasan' => $alasan];
        }
        if ($salah) {
            throw ValidationException::withMessages($salah);
        }

        try {
            DB::transaction(function () use ($shift, $lantai, $baris) {
                OB_Shift::create([
                    'tanggal' => today()->toDateString(), 'shift' => $shift,
                    'lantai_id' => $lantai->id, 'user_id' => Auth::id(),
                ])->detail()->createMany($baris);
            });
        } catch (UniqueConstraintViolationException $e) {
            return $kembali->with('error', 'Laporan lantai ini sudah dikirim, jadi isian Anda tidak disimpan.');
        }

        return $kembali->with('success', 'Laporan terkirim.');
    }

    private function pilihan(Request $request): array
    {
        $data = $request->validate([
            'shift'  => ['required', Rule::in(array_keys(OB_Kerjaan::SHIFT))],
            'lantai' => 'required|integer',
        ]);

        return [$data['shift'], OB_Lantai::where('aktif', true)->where('untuk_shift', true)->findOrFail($data['lantai'])];
    }

    private function laporan(string $shift, OB_Lantai $lantai): ?OB_Shift
    {
        return OB_Shift::with(['detail', 'user'])->whereDate('tanggal', today())
            ->where('shift', $shift)->where('lantai_id', $lantai->id)->first();
    }

    private function kerjaan(string $shift, OB_Lantai $lantai)
    {
        return $lantai->kerjaan()->with(['kategori', 'metode'])->berlaku(today())->untukShift($shift)
            ->get()->sortBy([['kategori.urutan', 'asc'], ['kategori.nama', 'asc'], ['nama', 'asc']])->values();
    }
}
