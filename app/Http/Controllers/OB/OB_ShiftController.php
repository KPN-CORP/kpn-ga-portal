<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Izin;
use App\Models\OB\OB_JamKerja;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Master;
use App\Models\OB\OB_Penempatan;
use App\Models\OB\OB_Setting;
use App\Models\OB\OB_Shift;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Form 1: Laporan Shift (OB). Satu lantai + shift bisa diisi beberapa OB: tiap OB mengirim laporannya sendiri
 * (kerjaan bersama + kerjaan yang ditugaskan khusus kepadanya / kepada OB yang ia gantikan). Setelah dikirim terkunci.
 * Semua tanggal memakai tanggal kerja: lembur shift Siang lewat tengah malam tetap tercatat di hari kemarin.
 */
class OB_ShiftController extends Controller
{
    public function index(Request $request)
    {
        $sekarang = OB_JamKerja::sekarang((int) Auth::id());
        $tanggal  = OB_Setting::tanggalKerja();
        $penempatan = OB_Penempatan::pada($tanggal)->where('user_id', Auth::id());
        $shiftSaya  = $penempatan->pluck('shift')->unique()->values();

        // Bawaan: shift penempatan bila OB hanya di satu shift (OB Pagi yang lembur malam tetap dibukakan shift Pagi)
        $shift = $request->query('shift');
        if (!is_string($shift) || !isset(OB_Kerjaan::SHIFT[$shift])) {
            $shift = $shiftSaya->count() === 1 ? $shiftSaya->first() : $sekarang;
        }

        $lantai    = OB_Lantai::untukShift();
        $hariIni   = OB_Shift::whereDate('tanggal', $tanggal)->get(['lantai_id', 'shift', 'user_id']);
        $terkirim  = $hariIni->where('shift', $shift)->groupBy('lantai_id');
        $sayaKirim = $hariIni->where('user_id', Auth::id())->countBy('shift');
        [$izinSaya, $gantikan] = $this->izin($tanggal);

        // Lantai penempatan saya (termasuk lantai OB yang saya gantikan) untuk shift yang dipilih
        $lantaiSaya = $penempatan->where('shift', $shift)->pluck('lantai_id')->unique()->values();
        $punyaPenempatan = $penempatan->isNotEmpty();
        // Shift dipilih sudah lewat jam selesainya = lembur (bukan salah pilih)
        $lembur = $shift !== $sekarang && OB_JamKerja::lewatSelesai((int) Auth::id(), $shift, $tanggal);

        return view('OB_monitoring.OB_shift_index', compact('shift', 'sekarang', 'lantai', 'terkirim', 'sayaKirim', 'tanggal', 'izinSaya', 'gantikan', 'lantaiSaya', 'punyaPenempatan', 'shiftSaya', 'lembur'));
    }

    public function isi(Request $request)
    {
        [$shift, $lantai] = $this->pilihan($request);

        $laporan = $this->laporan($shift, $lantai);
        $kerjaan = $laporan ? collect() : $this->kerjaan($shift, $lantai);
        $alasan  = OB_Master::pilihan('alasan');
        $sekarang = OB_JamKerja::sekarang((int) Auth::id());
        $tanggal  = OB_Setting::tanggalKerja();
        $rekan    = OB_Shift::with('user:id,name')->whereDate('tanggal', $tanggal)->where('shift', $shift)
            ->where('lantai_id', $lantai->id)->where('user_id', '!=', Auth::id())->orderBy('created_at')->get();
        [$izinSaya, $gantikan] = $this->izin($tanggal);

        $penempatan = OB_Penempatan::pada($tanggal)->where('user_id', Auth::id());
        $bukanLantaiSaya = $penempatan->isNotEmpty()
            && !$penempatan->contains(fn ($p) => $p['lantai_id'] === $lantai->id && $p['shift'] === $shift);
        $lembur = $shift !== $sekarang && OB_JamKerja::lewatSelesai((int) Auth::id(), $shift, $tanggal);

        return view('OB_monitoring.OB_shift_isi', compact('shift', 'lantai', 'laporan', 'kerjaan', 'alasan', 'rekan', 'sekarang', 'tanggal', 'izinSaya', 'gantikan', 'bukanLantaiSaya', 'lembur'));
    }

    public function store(Request $request)
    {
        [$shift, $lantai] = $this->pilihan($request);
        $kembali = redirect()->route('OB_shift.isi', ['shift' => $shift, 'lantai' => $lantai->id]);

        // Halaman dibuka di tanggal kerja sebelumnya lalu dikirim setelah berganti: jangan tercatat di tanggal yang salah.
        // Lembur lewat tengah malam tidak kena, karena tanggal kerjanya belum berganti.
        $tanggal = OB_Setting::tanggalKerja();
        if ($request->input('tanggal') !== $tanggal->toDateString()) {
            return $kembali->with('error', 'Tanggal kerja sudah berganti. Periksa lagi daftar kerjaan hari ini.');
        }

        $request->validate([
            'selesai'  => 'nullable|array',
            'alasan'   => 'nullable|array',
            'alasan.*' => ['nullable', 'string', Rule::in(OB_Master::pilihan('alasan')->pluck('nama'))],
        ], ['alasan.*.in' => 'Alasan tidak dikenal. Pilih dari daftar.']);

        // Daftar kerjaan diambil dari server, bukan dari form
        $kerjaan = $this->kerjaan($shift, $lantai);
        if ($kerjaan->isEmpty()) {
            return $kembali->with('error', 'Belum ada kerjaan untuk Anda di lantai dan shift ini.');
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
            DB::transaction(function () use ($shift, $lantai, $baris, $tanggal) {
                OB_Shift::create([
                    'tanggal' => $tanggal->toDateString(), 'shift' => $shift,
                    'lantai_id' => $lantai->id, 'user_id' => Auth::id(),
                ])->detail()->createMany($baris);
            });
        } catch (UniqueConstraintViolationException $e) {
            return $kembali->with('error', 'Anda sudah mengirim laporan lantai ini, jadi isian ini tidak disimpan.');
        }

        return $kembali->with('success', 'Laporan berhasil dikirim.');
    }

    /** [izin milik user ini pada tanggal itu | null, nama-nama OB yang ia gantikan] */
    private function izin($tanggal): array
    {
        $izin = OB_Izin::pada($tanggal);

        return [$izin->get(Auth::id()), $izin->where('pengganti_id', Auth::id())->map(fn ($i) => $i->user->name ?? '-')->values()];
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
        return OB_Shift::with(['detail', 'user'])->whereDate('tanggal', OB_Setting::tanggalKerja())
            ->where('shift', $shift)->where('lantai_id', $lantai->id)->where('user_id', Auth::id())->first();
    }

    private function kerjaan(string $shift, OB_Lantai $lantai)
    {
        $tanggal  = OB_Setting::tanggalKerja();
        $userId   = (int) Auth::id();
        $gantikan = array_map('intval', OB_Izin::digantikanOleh($userId, $tanggal));
        $baris    = OB_Penempatan::semua();

        // Kerjaan bersama + tugas khusus sendiri / OB yang ia gantikan, hanya di lantai + shift penempatan
        // pemilik tugasnya (pemilik tanpa penempatan: di semua lantai kerjaan itu).
        return $lantai->kerjaan()->with(['kategori', 'metode', 'petugas'])
            ->berlaku($tanggal)->untukShift($shift)->untukUser($userId, $gantikan)
            ->get()
            ->filter(fn ($k) => $k->petugas->isEmpty() || $k->petugas
                ->filter(fn ($p) => $p->id === $userId || in_array($p->id, $gantikan, true))
                ->contains(fn ($p) => OB_Penempatan::bertugas($baris, $p->id, $lantai->id, $shift)))
            ->sortBy([['kategori.urutan', 'asc'], ['kategori.nama', 'asc'], ['nama', 'asc']])->values();
    }
}
