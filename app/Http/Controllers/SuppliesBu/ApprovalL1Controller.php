<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\SuppliesBu\Permintaan;
use App\Notifications\SuppliesBuKabar;
use App\Support\SuppliesBuAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Persetujuan pertama oleh atasan pemohon (stock_ctl_user_profil.id_approver). */
class ApprovalL1Controller extends Controller
{
    public function index()
    {
        return view('supplies-bu.approval.l1', [
            'permintaan' => Permintaan::with(Permintaan::RELASI)->bawahan(Auth::id())
                ->where('status', 'pending_l1')->oldest()->get(),
        ]);
    }

    public function approve(Request $request, $id)
    {
        $request->validate(['jumlah_setuju' => 'required|numeric|min:0.01']);

        return $this->proses($id, function (Permintaan $p) use ($request) {
            if ($request->jumlah_setuju > $p->jumlah) {
                return 'Jumlah disetujui tidak boleh melebihi yang diminta (' . (float) $p->jumlah . ').';
            }
            $p->update(['jumlah' => $request->jumlah_setuju, 'status' => 'pending_admin', 'l1_by' => Auth::id(), 'l1_at' => now()]);

            return null;
        }, 'disetujui dan diteruskan ke admin area');
    }

    public function reject(Request $request, $id)
    {
        $request->validate(['alasan' => 'required|string|max:500']);

        return $this->proses($id, function (Permintaan $p) use ($request) {
            $p->update(['status' => 'ditolak', 'ditolak_by' => Auth::id(), 'ditolak_at' => now(), 'alasan_tolak' => $request->alasan]);

            return null;
        }, 'ditolak');
    }

    private function proses($id, callable $aksi, string $hasil)
    {
        [$p, $gagal] = DB::transaction(function () use ($id, $aksi) {
            $p = Permintaan::lockForUpdate()->findOrFail($id);
            abort_unless(Permintaan::whereKey($id)->bawahan(Auth::id())->exists(), 403, 'Anda bukan atasan dari pemohon ini.');

            return [$p, $p->status !== 'pending_l1' ? 'Permintaan ini sudah diproses.' : $aksi($p)];
        });

        if ($gagal) {
            return back()->withErrors($gagal);
        }

        rescue(fn () => $p->status === 'ditolak'
            ? $p->pemohon->notify(new SuppliesBuKabar("Permintaan {$p->no_tampil} ditolak atasan.", route('supplies-bu.permintaan.index', ['status' => 'ditolak'])))
            : Notification::send(SuppliesBuAkses::pemroses($p->id_area_kerja, $p->id_bisnis_unit), new SuppliesBuKabar(
                "Permintaan {$p->no_tampil} dari {$p->pemohon->name} menunggu approval admin.",
                route('supplies-bu.approval.admin.index')
            )));

        return redirect()->route('supplies-bu.approval.l1.index')->with('success', "Permintaan {$p->no_tampil} {$hasil}.");
    }
}
