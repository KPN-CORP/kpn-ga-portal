<?php

namespace App\Http\Controllers\SuppliesBu;

use App\Http\Controllers\Controller;
use App\Models\SuppliesBu\Permintaan;
use App\Support\SuppliesBuAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Grafik jumlah permintaan per area. Permintaan yang dibatalkan pemohon tidak dihitung. */
class GrafikController extends Controller
{
    use PilihanArea;

    private const MAKS_DAFTAR = 200;

    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $semuaArea = $this->areaTerlihat(SuppliesBuAkses::untuk(Auth::user()));
        $unit      = $semuaArea->pluck('bisnisUnit.nama_bisnis_unit', 'id_bisnis_unit')->sort();
        $areas     = $semuaArea->when($request->filled('unit'), fn ($a) => $a->where('id_bisnis_unit', (int) $request->unit));

        $jumlah = $this->query($dari, $sampai)->whereIn('id_area_kerja', $areas->pluck('id_area_kerja'))
            ->selectRaw('id_area_kerja, COUNT(*) total')->groupBy('id_area_kerja')->pluck('total', 'id_area_kerja');

        return view('supplies-bu.laporan.grafik', [
            'dari'   => $dari,
            'sampai' => $sampai,
            'unit'   => $unit,
            'batang' => $areas->filter(fn ($a) => $jumlah->has($a->id_area_kerja))->map(fn ($a) => [
                'id'     => $a->id_area_kerja,
                'nama'   => $a->nama_area . ($unit->count() > 1 ? ' (' . ($a->bisnisUnit->nama_bisnis_unit ?? '-') . ')' : ''),
                'jumlah' => (int) $jumlah[$a->id_area_kerja],
            ])->sortByDesc('jumlah')->values(),
            'kosong' => $areas->count() - $jumlah->count(),
        ]);
    }

    /** Isi panel kanan saat sebuah batang diklik. */
    public function area(Request $request, int $id)
    {
        [$dari, $sampai] = $this->periode($request);
        abort_unless($this->areaTerlihat(SuppliesBuAkses::untuk(Auth::user()))->contains('id_area_kerja', $id), 403);
        $query = $this->query($dari, $sampai)->where('id_area_kerja', $id);

        return response()->json([
            'status' => (clone $query)->selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status'),
            'daftar' => $query->with(Permintaan::RELASI)->latest()->latest('id')->limit(self::MAKS_DAFTAR)->get()->map->ringkas(),
        ]);
    }

    private function periode(Request $request): array
    {
        $request->validate([
            'dari' => 'nullable|date', 'sampai' => 'nullable|date|after_or_equal:dari', 'unit' => 'nullable|integer',
        ]);

        return [
            $request->input('dari') ?: now()->startOfYear()->format('Y-m-d'),
            $request->input('sampai') ?: now()->format('Y-m-d'),
        ];
    }

    private function query(string $dari, string $sampai)
    {
        return Permintaan::where('status', '!=', 'dibatalkan')->whereDate('created_at', '>=', $dari)->whereDate('created_at', '<=', $sampai);
    }
}
