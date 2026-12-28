<?php

namespace App\Http\Controllers\KN;

use App\Http\Controllers\Controller;
use App\Models\KN\KN_Pengajuan;
use App\Services\KN\KN_AlurService;
use Illuminate\Http\Request;

/** Persetujuan atasan (L1). Hanya pengajuan yang approver_id-nya user ini. */
class KN_ApprovalController extends Controller
{
    public const KEPUTUSAN = ['setuju', 'revisi', 'tolak'];

    public function index(Request $request)
    {
        $q = KN_Pengajuan::where('approver_id', $request->user()->id)->with('pemohon:id,name', 'bu');

        return view('KN_kartunama.KN_approval_index', [
            'tunggu' => (clone $q)->where('status', 'menunggu_l1')->orderBy('status_at')->get(),
            'lain'   => (clone $q)->where('status', '!=', 'menunggu_l1')->latest('id')->paginate(20),
        ]);
    }

    public function putuskan(Request $request, KN_Pengajuan $pengajuan, KN_AlurService $alur)
    {
        abort_unless($pengajuan->approver_id === $request->user()->id, 403);
        $data = $request->validate([
            'keputusan' => 'required|in:' . implode(',', self::KEPUTUSAN),
            'alasan'    => 'required_unless:keputusan,setuju|nullable|string|max:500',
        ], ['alasan.required_unless' => 'Alasan wajib diisi untuk revisi atau penolakan.']);

        [$ke, $aksi] = match ($data['keputusan']) {
            'setuju' => ['menunggu_admin', 'Disetujui atasan'],
            'revisi' => ['revisi', 'Atasan minta revisi'],
            'tolak'  => ['ditolak', 'Ditolak atasan'],
        };
        $alasan = $data['keputusan'] === 'setuju' ? null : $data['alasan'];
        $alur->pindah($pengajuan, $request->user(), ['menunggu_l1'], $ke, $aksi, $alasan, ['alasan' => $alasan]);

        return redirect()->route('KN_approval.index')->with('success', $pengajuan->nomor() . ': ' . mb_strtolower($aksi) . '.');
    }
}
