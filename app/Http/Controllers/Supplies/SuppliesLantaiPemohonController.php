<?php

namespace App\Http\Controllers\Supplies;

use App\Http\Controllers\Controller;
use App\Models\Supplies\SuppliesPermintaan;
use App\Support\SuppliesLantai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Posisi lantai tiap pemohon: dipakai grafik untuk permintaan lama yang lantainya tidak tercatat. */
class SuppliesLantaiPemohonController extends Controller
{
    public function index()
    {
        $peta = SuppliesLantai::petaPemohon();

        $pemohon = SuppliesPermintaan::with('pemohon')
            ->get(['id', 'id_user_pemohon', 'lantai', 'keterangan'])
            ->groupBy('id_user_pemohon')
            ->map(function ($baris, $userId) use ($peta) {
                $tercatat = $baris->map(fn ($p) => $p->lantai ?: SuppliesLantai::dariCatatan($p->keterangan));

                return [
                    'id'     => $userId,
                    'nama'   => $baris->first()->pemohon->name ?? '-',
                    'total'  => $baris->count(),
                    'kosong' => $tercatat->filter(fn ($l) => $l === null)->count(),
                    'sebut'  => $tercatat->filter()->countBy()->sortDesc(),
                    'lantai' => $peta->get($userId),
                ];
            })->sortByDesc('kosong')->values();

        return view('supplies.lantai_pemohon', [
            'pemohon' => $pemohon,
            'pilihan' => SuppliesLantai::pilihan(),
            'siap'    => SuppliesLantai::siap(),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless(SuppliesLantai::siap(), 503, 'Tabel ' . SuppliesLantai::TABEL_PEMOHON . ' belum dibuat.');

        $data = $request->validate([
            'lantai'   => 'required|array',
            'lantai.*' => ['nullable', 'string', Rule::in(SuppliesLantai::pilihan())],
        ], [], ['lantai.*' => 'lantai']);

        $sah = SuppliesPermintaan::whereIn('id_user_pemohon', array_keys($data['lantai']))->distinct()->pluck('id_user_pemohon');

        DB::transaction(function () use ($data, $sah) {
            foreach ($sah as $userId) {
                $lantai = $data['lantai'][$userId] ?? null;
                if ($lantai) {
                    DB::table(SuppliesLantai::TABEL_PEMOHON)->updateOrInsert(
                        ['user_id' => $userId],
                        ['lantai' => $lantai, 'diubah_oleh' => Auth::id(), 'updated_at' => now()]
                    );
                } else {
                    DB::table(SuppliesLantai::TABEL_PEMOHON)->where('user_id', $userId)->delete();
                }
            }
        });

        return redirect()->route('supplies.lantai-pemohon.index')->with('success', 'Posisi lantai pemohon disimpan. Grafik langsung mengikuti.');
    }
}
