<?php

namespace App\Http\Controllers\Memos;

use App\Http\Controllers\Controller;
use App\Models\Memos\Memos;
use App\Models\Memos\MemosAttachments;
use App\Services\Memos\ArandraInvoiceReader;
use App\Services\Memos\ArandraMemoBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Memo dari invoice Arandra: upload banyak PDF -> tinjau -> buat memo draft per PT.
 * File sementara ada di disk privat, di folder milik user yang mengupload, dan dihapus setelah sehari.
 */
class MemoInvoiceController extends Controller
{
    private const FOLDER = 'memo-invoice';
    private const MAKS_FILE = 200;

    public function form()
    {
        $this->authorize('create', Memos::class);
        $this->bersihkan();

        return view('Memos.Memos.invoice');
    }

    /** Dipanggil berulang per beberapa file, supaya tidak terkena batas jumlah file PHP. */
    public function unggah(Request $request)
    {
        $this->authorize('create', Memos::class);
        $request->validate([
            'token'  => 'nullable|uuid',
            'file'   => 'required|array|max:5',
            'file.*' => 'file|mimes:pdf|max:5120',
        ]);
        $token = $request->input('token') ?: (string) Str::uuid();
        $folder = $this->folder($token);
        abort_if(count($this->disk()->files($folder)) >= self::MAKS_FILE * 2, 422, 'Maksimal ' . self::MAKS_FILE . ' file sekali upload.');

        foreach ($request->file('file') as $f) {
            $id = (string) Str::uuid();
            $path = $f->storeAs($folder, $id . '.pdf', MemosAttachments::DISK);
            abort_unless($path, 500, 'File gagal disimpan.');
            $this->disk()->put("$folder/$id.json", json_encode([
                'nama' => $f->getClientOriginalName(),
                'path' => $path,
                'isi'  => ArandraInvoiceReader::baca($this->disk()->path($path)),
            ]));
        }

        return response()->json(['token' => $token]);
    }

    public function tinjau(string $token, ArandraMemoBuilder $builder)
    {
        $this->authorize('create', Memos::class);
        $berkas = $this->berkas($token);
        if ($berkas->isEmpty()) {
            return redirect()->route('memos.invoice.form')->with('error', 'File upload sudah tidak ada. Silakan upload lagi.');
        }

        return view('Memos.Memos.invoice_tinjau', $builder->susun($berkas, auth()->user()) + ['token' => $token, 'jumlah' => $berkas->count()]);
    }

    public function buat(Request $request, string $token, ArandraMemoBuilder $builder)
    {
        $this->authorize('create', Memos::class);
        $request->validate(['pilih' => 'required|array', 'pilih.*' => 'string'], ['pilih.required' => 'Pilih minimal satu memo.']);

        $kembali = redirect()->route('memos.invoice.form');
        $berkas = $this->berkas($token);
        if ($berkas->isEmpty()) {
            // Termasuk klik dua kali: folder sudah dipakai dan dihapus oleh klik pertama
            return $kembali->with('error', 'File upload sudah dipakai atau dihapus. Cek daftar memo, atau upload lagi.');
        }
        $kunci = cache()->lock('memo-invoice:' . $token, 120);
        if (! $kunci->get()) {
            return $kembali->with('error', 'Memo sedang dibuat. Tunggu sebentar lalu cek daftar memo.');
        }

        $jadi = collect();
        try {
            foreach ($builder->susun($berkas, auth()->user())['memo']->whereIn('kunci', $request->input('pilih')) as $m) {
                $jadi->push($builder->buat($m, auth()->user()));
            }
            $this->disk()->deleteDirectory($this->folder($token));
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('memos.invoice.tinjau', $token)->with('error', ($jadi->isEmpty() ? 'Memo gagal dibuat.' : $jadi->count() . ' memo sudah dibuat, sisanya gagal.') . ' Silakan coba lagi.');
        } finally {
            $kunci->release();
        }

        $pesan = $jadi->count() . ' draf memo dibuat dari invoice. Periksa isinya sebelum submit. Draf dihapus otomatis setelah ' . Memos::DRAFT_TTL_DAYS . ' hari tanpa pembaruan.';

        return redirect()->route('memos.index')->with('success', $pesan);
    }

    /** @return Collection<int, array{nama:string, path:string, isi:array}> */
    private function berkas(string $token): Collection
    {
        abort_unless(Str::isUuid($token), 404);

        return collect($this->disk()->files($this->folder($token)))
            ->filter(fn ($f) => str_ends_with($f, '.json'))
            ->map(fn ($f) => json_decode((string) $this->disk()->get($f), true))
            ->filter()->sortBy('nama')->values();
    }

    private function bersihkan(): void
    {
        foreach ($this->disk()->directories(self::FOLDER . '/' . auth()->id()) as $d) {
            $f = $this->disk()->files($d);
            if (! $f || $this->disk()->lastModified($f[0]) < now()->subDay()->timestamp) {
                $this->disk()->deleteDirectory($d);
            }
        }
    }

    private function folder(string $token): string
    {
        return self::FOLDER . '/' . auth()->id() . '/' . $token;
    }

    private function disk()
    {
        return Storage::disk(MemosAttachments::DISK);
    }
}
