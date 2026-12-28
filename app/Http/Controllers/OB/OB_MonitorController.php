<?php

namespace App\Http\Controllers\OB;

use App\Http\Controllers\Controller;
use App\Models\OB\OB_Izin;
use App\Models\OB\OB_JamKerja;
use App\Models\OB\OB_Kerjaan;
use App\Models\OB\OB_Log;
use App\Models\OB\OB_Penempatan;
use App\Models\User;
use App\Models\OB\OB_Shift;
use App\Models\OB\OB_Lantai;
use App\Models\OB\OB_Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Monitor per lantai dan shift (Supervisor). */
class OB_MonitorController extends Controller
{
    /** Pintu masuk dari dashboard: arahkan sesuai peran. */
    public function beranda()
    {
        $user = Auth::user();
        abort_unless($user->isObSupervisor() || $user->isObUser(), 403, 'Anda tidak memiliki akses ke Monitoring OB.');

        return redirect()->route($user->isObSupervisor() ? 'OB_monitor.index' : 'OB_shift.index');
    }

    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
        $tanggal = Carbon::parse($request->query('tanggal') ?: OB_Setting::tanggalKerja())->startOfDay();

        $laporan = OB_Shift::with(['detail', 'user', 'lantai'])->whereDate('tanggal', $tanggal)->orderBy('created_at')->get();

        // Lantai yang sekarang nonaktif tetap tampil bila ada laporannya pada tanggal itu
        $lantai = OB_Lantai::untukShift()->concat($laporan->pluck('lantai'))->unique('id')->values();

        // $jumlah: banyak kerjaan per lantai + shift. $menunggu: kerjaan khusus yang petugasnya belum kirim.
        // Petugas yang sedang izin tidak ditagih; bila ada pengganti, yang ditagih penggantinya.
        $izin     = OB_Izin::pada($tanggal);
        $baris    = OB_Penempatan::semua();
        $efektif  = OB_Penempatan::efektif($baris, $izin);
        $laporan  = $laporan->groupBy(fn ($r) => $r->lantai_id . '-' . $r->shift);
        $jumlah   = $menunggu = [];
        foreach (OB_Kerjaan::with(['lantai:id', 'petugas' => fn ($q) => $q->select('users.id', 'users.name')])->berlaku($tanggal)->get() as $k) {
            foreach ($k->lantai as $l) {
                foreach ($k->shift === 'keduanya' ? array_keys(OB_Kerjaan::SHIFT) : [$k->shift] as $s) {
                    $jumlah[$l->id][$s] = ($jumlah[$l->id][$s] ?? 0) + 1;
                    $sudah = $laporan->get($l->id . '-' . $s, collect())->pluck('user_id');
                    // Per petugas: yang izin tidak ditagih; bila punya pengganti, penggantinya yang ditagih
                    $penanggung = [];
                    foreach ($k->petugas as $u) {
                        $i = $izin->get($u->id);
                        // Hanya di lantai + shift penempatan petugas itu (tanpa penempatan: semua lantai kerjaan)
                        if ($sudah->contains($u->id) || !OB_Penempatan::bertugas($baris, $u->id, $l->id, $s)) {
                            continue;
                        }
                        // Baru ditagih setelah jam kerja penanggungnya mulai
                        if (!$i) {
                            if (OB_JamKerja::sudahMulai($u->id, $s, $tanggal)) {
                                $penanggung[] = $u->name;
                            }
                        } elseif ($i->pengganti && !$sudah->contains($i->pengganti->id) && OB_JamKerja::sudahMulai($i->pengganti->id, $s, $tanggal)) {
                            $penanggung[] = $i->pengganti->name . ' (ganti ' . $u->name . ')';
                        }
                    }
                    foreach ($penanggung as $nama) {
                        $menunggu[$l->id][$s][$nama][] = $k->nama;
                    }
                }
            }
        }

        // OB yang ditempatkan per sel (sudah memperhitungkan izin & pengganti)
        $namaUser = User::whereIn('id', $efektif->pluck('user_id')->merge($efektif->pluck('ganti_id'))->filter()->unique())->pluck('name', 'id');
        $tempat   = [];
        foreach ($efektif as $p) {
            $tempat[$p['lantai_id']][$p['shift']][$p['user_id']] = ($namaUser[$p['user_id']] ?? '-') . ($p['ganti_id'] ? ' (ganti ' . ($namaUser[$p['ganti_id']] ?? '-') . ')' : '');
        }

        // Status tiap sel: terkirim / sebagian (ada OB penempatan yang belum kirim) / belum / mulai (belum waktunya) / kosong
        $status = $kurang = [];
        $hitung = ['terkirim' => 0, 'sebagian' => 0, 'belum' => 0, 'mulai' => 0, 'kosong' => 0];
        foreach ($lantai as $l) {
            foreach (array_keys(OB_Kerjaan::SHIFT) as $s) {
                $kirim  = $laporan->get($l->id . '-' . $s, collect())->pluck('user_id');
                $wajib  = $tempat[$l->id][$s] ?? [];
                // Per OB: yang jam kerjanya sudah mulai dan belum kirim. Sel dianggap mulai bila ada OB-nya yang sudah mulai.
                $sudahMulai = array_filter($wajib, fn ($nama, $uid) => OB_JamKerja::sudahMulai((int) $uid, $s, $tanggal), ARRAY_FILTER_USE_BOTH);
                $mulai  = $wajib ? (bool) $sudahMulai : OB_JamKerja::sudahMulai(null, $s, $tanggal);
                $kurang[$l->id][$s] = array_diff_key($sudahMulai, array_flip($kirim->all()));
                $st = empty($jumlah[$l->id][$s]) && $kirim->isEmpty() ? 'kosong'
                    : ($kirim->isNotEmpty() ? ($kurang[$l->id][$s] ? 'sebagian' : 'terkirim') : ($mulai ? 'belum' : 'mulai'));
                $status[$l->id][$s] = $st;
                $hitung[$st]++;
            }
        }

        $detail  = $laporan->flatten(1)->flatMap->detail;
        $ringkas = [
            'sel'      => [$hitung['terkirim'] + $hitung['sebagian'], $hitung['terkirim'] + $hitung['sebagian'] + $hitung['belum']],
            'kurangOb' => collect($kurang)->sum(fn ($per) => collect($per)->sum(fn ($o) => count($o))),
            'belum'    => $hitung['belum'],
            'mulai'    => $hitung['mulai'],
            'laporan'  => $laporan->flatten(1)->count(),
            'ob'       => $laporan->flatten(1)->pluck('user_id')->unique()->count(),
            'selesai'  => $detail->count() ? round($detail->where('selesai', true)->count() / $detail->count() * 100) : null,
            'terlewat' => $detail->where('selesai', false)->count(),
            'menunggu' => collect($menunggu)->sum(fn ($per) => collect($per)->sum(fn ($orang) => count($orang))),
        ];

        $logs = OB_Log::with('user')->whereDate('tanggal', $tanggal)->orderBy('jam_mulai')->get();

        return view('OB_monitoring.OB_monitor_index', compact('tanggal', 'lantai', 'laporan', 'jumlah', 'menunggu', 'status', 'ringkas', 'logs', 'izin', 'tempat', 'kurang'));
    }
}
