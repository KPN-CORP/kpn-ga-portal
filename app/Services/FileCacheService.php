<?php

namespace App\Services;

use App\Models\GaFile;
use App\Models\GaFileAccessRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Lapisan penyimpanan GA Portal: Cloud = cache, Local KPN = master permanen.
 * Local tidak bisa dijangkau dari luar, jadi semua transfer diinisiasi agent Local.
 */
class FileCacheService
{
    public function normalize(string $path): string
    {
        return ltrim(str_replace('\\', '/', $path), '/');
    }

    /**
     * Daftarkan / perbarui file yang SUDAH final di disk Cloud.
     * - File baru   : version 1, local_exists=0. Tidak ada jadwal hapus; Cloud hanya dihapus manual.
     * - Isi berubah : version++, Local harus sinkron ulang (local_exists=0).
     * - $legacy=true: untuk file lama (backfill), waktu upload diambil dari waktu file.
     */
    public function register(string $disk, string $path, bool $legacy = false): ?GaFile
    {
        $path = $this->normalize($path);
        $storage = Storage::disk($disk);

        if ($path === '' || ! $storage->exists($path)) {
            return null;
        }

        $full = $storage->path($path);
        $sha = hash_file('sha256', $full);
        $size = filesize($full);
        $mime = @mime_content_type($full) ?: null;
        $uploadedAt = $legacy ? \Illuminate\Support\Carbon::createFromTimestamp(filemtime($full), config('app.timezone')) : now();

        $file = GaFile::lookup($disk, $path);

        if (! $file) {
            return GaFile::create([
                'disk'               => $disk,
                'path'               => $path,
                'path_hash'          => sha1($path),
                'size'               => $size,
                'mime'               => $mime,
                'sha256'             => $sha,
                'version'            => 1,
                'local_exists'       => false,
                'cloud_exists'       => true,
                'cloud_uploaded_at'  => $uploadedAt,
                'cloud_delete_after' => null,
            ]);
        }

        if (! hash_equals($file->sha256, $sha)) {
            // Isi berubah (ditimpa / dikompres di tempat) -> versi baru, Local wajib sinkron ulang
            $file->update([
                'size'               => $size,
                'mime'               => $mime,
                'sha256'             => $sha,
                'version'            => $file->version + 1,
                'local_exists'       => false,
                'local_sha256'       => null,
                'local_verified_at'  => null,
                'local_rechecked_at' => null,
                'local_problem'      => null,
                'local_problem_at'   => null,
                'cloud_exists'       => true,
                'cloud_uploaded_at'  => now(),
                'cloud_delete_after' => null,
            ]);
        } else {
            $changes = $file->cloud_exists ? [] : ['cloud_exists' => true];

            // Isi sama tetapi waktu file lebih baru dari catatan: samakan, supaya discover tidak
            // menganggap file ini "berubah" terus-menerus dan menghabiskan jatah tiap panggilan.
            $mtime = \Illuminate\Support\Carbon::createFromTimestamp(filemtime($full), config('app.timezone'));
            if (! $file->cloud_uploaded_at || $file->cloud_uploaded_at->lt($mtime)) {
                $changes['cloud_uploaded_at'] = $mtime;
            }

            if ($changes) {
                $file->update($changes);
            }
        }

        return $file->fresh();
    }

    /**
     * Sajikan file. Jika tidak ada di Cloud tetapi aman di Local, buat request
     * pengambilan dan kembalikan status 202 (JSON untuk loader, halaman tunggu untuk browser).
     * File yang belum terdaftar (legacy) tetap dilayani seperti sebelumnya.
     */
    public function respond(Request $request, string $disk, string $path, array $headers = [])
    {
        $path = $this->normalize($path);
        $storage = Storage::disk($disk);
        $file = GaFile::lookup($disk, $path);

        if ($storage->exists($path)) {
            if ($file) {
                $this->touchViewed($file);
            }
            $full = $storage->path($path);
            $mime = ($file && $file->mime) ? $file->mime : (@mime_content_type($full) ?: 'application/octet-stream');

            return response()->file($full, array_merge(['Content-Type' => $mime], $headers));
        }

        if (! $file || ! $file->isLocalVerified()) {
            abort(404, 'File tidak ditemukan');
        }

        return $this->restoringResponse($request, $file);
    }

    /** File ada di Cloud, atau tidak ada tetapi bisa diambil lagi dari Local. */
    public function tersedia(string $disk, ?string $path): bool
    {
        $path = $this->normalize((string) $path);

        return $path !== ''
            && (Storage::disk($disk)->exists($path) || (bool) GaFile::lookup($disk, $path)?->isLocalVerified());
    }

    /**
     * Untuk modul yang membaca file langsung dari disk: panggil SETELAH cek hak akses, SEBELUM membaca file.
     * $kandidat = beberapa kemungkinan lokasi SATU file (relatif storage/app, mis. 'private/x.jpg', atau absolut).
     * Bila tidak satu pun ada di Cloud tetapi ada di Local, request dihentikan dengan respons "sedang diambil".
     *
     * @throws HttpResponseException
     */
    public function pastikanAda(string|array $kandidat): void
    {
        if ($file = $this->perluDiambil((array) $kandidat)) {
            throw new HttpResponseException($this->restoringResponse(request(), $file));
        }
    }

    /**
     * Seperti pastikanAda(), untuk BANYAK file sekaligus (export Excel / PDF): semua yang hanya ada di Local
     * diminta bersamaan, lalu halaman tunggu memuat ulang sampai semuanya tersedia.
     *
     * @throws HttpResponseException
     */
    public function pastikanSemuaAda(iterable $paths): void
    {
        $terakhir = null;
        foreach ($paths as $path) {
            if ($file = $this->perluDiambil([$path])) {
                $this->requestRestore($file, auth()->id());
                $terakhir = $file;
            }
        }

        if ($terakhir) {
            throw new HttpResponseException($this->restoringResponse(request(), $terakhir));
        }
    }

    /** null bila salah satu kandidat sudah ada di Cloud, atau tidak ada yang bisa diambil dari Local. */
    private function perluDiambil(array $kandidat): ?GaFile
    {
        $root = $this->normalize(storage_path('app')) . '/';
        $paths = [];
        foreach ($kandidat as $p) {
            $p = $this->normalize((string) $p);
            $p = str_starts_with($p, $root) ? substr($p, strlen($root)) : $p;
            if (preg_match('#^(public|private)/.#', $p) && ! str_contains($p, '..') && ! str_contains($p, "\0")) {
                $paths[] = $p;
            }
        }

        foreach ($paths as $p) {
            if (is_file(storage_path('app/' . $p))) {
                return null;
            }
        }

        foreach (array_unique($paths) as $p) {
            [$akar, $rel] = explode('/', $p, 2);
            foreach ($akar === 'public' ? ['public'] : ['local', 'private'] as $disk) {
                $file = GaFile::lookup($disk, $rel);
                if ($file && $file->isLocalVerified()) {
                    return $file;
                }
            }
        }

        return null;
    }

    /** Minta file ke agent Local dan kembalikan respons 202 sesuai jenis peminta. */
    private function restoringResponse(Request $request, GaFile $file)
    {
        // cloud_exists sengaja tidak diubah: database dipakai bersama beberapa server, jadi file yang
        // tidak ada di server INI belum tentu tidak ada di Cloud. completeRestore() yang membetulkannya.
        $req = $this->requestRestore($file, auth()->id());
        $statusUrl = route('files.request-status', $req->id);

        $accept = (string) $request->header('Accept', '');
        if (! $request->ajax() && ! $request->wantsJson() && str_contains($accept, 'text/html')) {
            return response()->view('files.restoring', ['statusUrl' => $statusUrl], 202)
                ->header('Cache-Control', 'no-store');
        }

        // <img src="..."> biasa tidak bisa menunggu: tampilkan gambar keterangan, bukan ikon rusak
        if (! $request->ajax() && str_starts_with($accept, 'image/')) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 150" width="300" height="150">'
                . '<rect width="300" height="150" fill="#f3f4f6"/>'
                . '<g font-family="sans-serif" fill="#374151" text-anchor="middle">'
                . '<text x="150" y="70" font-size="14" font-weight="600">Mengambil foto dari server lokal</text>'
                . '<text x="150" y="93" font-size="12">Muat ulang halaman sebentar lagi</text></g></svg>';

            return response($svg, 202, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'no-store']);
        }

        return response()->json([
            'status'     => 'restoring',
            'request_id' => $req->id,
            'status_url' => $statusUrl,
        ], 202)->header('Cache-Control', 'no-store')->header('Retry-After', '2');
    }

    /**
     * Maksimal satu request aktif per file; user berikutnya bergabung ke request yang sama.
     */
    public function requestRestore(GaFile $file, ?int $userId): GaFileAccessRequest
    {
        return DB::transaction(function () use ($file, $userId) {
            GaFile::whereKey($file->id)->lockForUpdate()->first();

            $active = GaFileAccessRequest::where('file_id', $file->id)
                ->whereIn('status', ['PENDING', 'PROCESSING'])
                ->orderBy('id')
                ->first();

            if ($active) {
                return $active;
            }

            return GaFileAccessRequest::create([
                'file_id'      => $file->id,
                'status'       => 'PENDING',
                'requested_by' => $userId,
            ]);
        });
    }

    /**
     * Terima file hasil upload agent (Local -> Cloud). Checksum harus sama dengan master.
     * Ditulis ke file .part lebih dulu lalu dipindah, supaya pembaca tidak pernah melihat file setengah jadi.
     */
    public function completeRestore(GaFile $file, UploadedFile $upload): array
    {
        $sha = hash_file('sha256', $upload->getRealPath());
        if (! hash_equals($file->sha256, $sha)) {
            return [false, 'Checksum file dari Local tidak cocok'];
        }

        $storage = Storage::disk($file->disk);
        $dir = dirname($file->path);
        $dir = ($dir === '.' ? '' : $dir);
        $base = basename($file->path);
        $tmp = ($dir === '' ? '' : $dir . '/') . $base . '.part';

        $storage->putFileAs($dir, $upload, $base . '.part');

        if ($storage->exists($file->path)) {
            $storage->delete($file->path);
        }
        $storage->move($tmp, $file->path);

        if (! $storage->exists($file->path) || ! hash_equals($file->sha256, hash_file('sha256', $storage->path($file->path)))) {
            return [false, 'Verifikasi file di Cloud gagal setelah ditulis'];
        }

        $file->update([
            'cloud_exists'       => true,
            'cloud_uploaded_at'  => now(),
            'cloud_delete_after' => null,
        ]);

        return [true, 'OK'];
    }

    /**
     * Hapus salinan Cloud. Hanya boleh bila Local sudah terverifikasi untuk versi yang sama.
     * Hanya dipanggil dari tombol "Hapus dari Cloud" (manual) - jangan dipanggil dari cron.
     */
    public function deleteFromCloud(GaFile $file): array
    {
        if (config('gafiles.cleanup_paused')) {
            return [false, 'Penghapusan Cloud sedang dijeda (GAFILES_CLEANUP_PAUSED) - tidak dihapus'];
        }

        if (! $file->isLocalVerified()) {
            return [false, 'Belum tersalin / terverifikasi di server Local - tidak dihapus'];
        }

        if (! $file->isLocalFresh()) {
            return [false, 'Verifikasi ulang file Local belum ada / kedaluwarsa (agent verify) - tidak dihapus'];
        }

        $storage = Storage::disk($file->disk);

        if ($storage->exists($file->path)) {
            if ((int) filesize($storage->path($file->path)) !== (int) $file->size) {
                return [false, 'Ukuran file di Cloud berbeda dari versi yang terverifikasi - tidak dihapus'];
            }
            $storage->delete($file->path);
        }

        $file->update(['cloud_exists' => false, 'cloud_delete_after' => null]);

        return [true, 'Dihapus dari Cloud (file tetap ada di Local)'];
    }

    private function touchViewed(GaFile $file): void
    {
        if (! $file->last_viewed_at || $file->last_viewed_at->lt(now()->subHour())) {
            $file->updateQuietly(['last_viewed_at' => now()]);
        }
    }
}
