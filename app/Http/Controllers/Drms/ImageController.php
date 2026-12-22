<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\ExpenseReport;
use App\Models\Drms\FuelLog;
use App\Models\Drms\ReimbursementItem;
use App\Models\Drms\Repair;
use App\Models\Drms\ServiceSchedule;
use App\Models\Drms\TripLog;
use App\Models\Drms\VehicleDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ImageController extends Controller
{
    /** Ekstensi gambar yang boleh dilihat di viewer / diputar. */
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function show($path)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Anda harus login.');
        }

        $this->authorizeImageAccess($user, $path);

        $fullPath = $this->resolveFullPath($path);

        // Tanpa cache lama (max-age) supaya foto yang baru diputar langsung tampil benar.
        // Browser tetap hemat bandwidth lewat ETag: file tidak berubah -> 304.
        $etag = '"' . md5($fullPath . filemtime($fullPath) . filesize($fullPath)) . '"';
        $sent = trim((string) request()->header('If-None-Match'));
        if ($sent !== '' && preg_replace('#^W/#', '', $sent) === $etag) {
            return response('', 304, ['ETag' => $etag, 'Cache-Control' => 'private, no-cache']);
        }

        $mime = mime_content_type($fullPath) ?: 'image/jpeg';
        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-cache',
            'ETag' => $etag,
        ]);
    }

    /**
     * Halaman viewer foto: putar kiri/kanan, zoom, dan (khusus admin) simpan rotasi permanen.
     * File non-gambar (mis. PDF) langsung diteruskan ke tampilan biasa.
     */
    public function viewer($path)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Anda harus login.');
        }

        $this->authorizeImageAccess($user, $path);
        $fullPath = $this->resolveFullPath($path);
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        if (!in_array($ext, self::IMAGE_EXT, true)) {
            return redirect()->route('drms.private.image', $path);
        }

        $canRotate = $this->canRotate($user) && extension_loaded('gd');

        return view('drms.image_viewer', [
            'src'       => route('drms.private.image', $path) . '?v=' . filemtime($fullPath),
            'filename'  => basename($fullPath),
            'path'      => $path,
            'rotateUrl' => $canRotate ? route('drms.private.image.rotate') : null,
        ]);
    }

    /**
     * Simpan rotasi gambar secara permanen (menimpa file aktif).
     * Body: path, degrees = 90 | 180 | 270 (searah jarum jam).
     * Hanya admin / superadmin DRMS.
     */
    public function rotate(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403, 'Anda harus login.');
        }
        if (!$this->canRotate($user)) {
            return response()->json(['message' => 'Anda tidak berwenang mengubah foto ini.'], 403);
        }

        $path = (string) $request->input('path');
        $degrees = (int) $request->input('degrees');
        if (!in_array($degrees, [90, 180, 270], true)) {
            return response()->json(['message' => 'Sudut rotasi tidak valid.'], 422);
        }

        // Aturan akses yang sama dengan melihat foto (BU yang sama, dst.)
        $this->authorizeImageAccess($user, $path);
        $fullPath = $this->resolveFullPath($path);

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if (!in_array($ext, self::IMAGE_EXT, true) || !extension_loaded('gd')) {
            return response()->json(['message' => 'Jenis file ini tidak bisa diputar.'], 422);
        }

        $loaders = [
            'jpg' => 'imagecreatefromjpeg', 'jpeg' => 'imagecreatefromjpeg',
            'png' => 'imagecreatefrompng', 'gif' => 'imagecreatefromgif', 'webp' => 'imagecreatefromwebp',
        ];
        $img = @$loaders[$ext]($fullPath);
        if (!$img) {
            return response()->json(['message' => 'Gagal membaca gambar.'], 500);
        }

        // Browser menampilkan JPEG sesuai EXIF, sedangkan GD mengabaikannya. Samakan dulu.
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($fullPath);
            $fix = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($fix) {
                $img = imagerotate($img, $fix, 0);
            }
        }

        // imagerotate berputar berlawanan arah jarum jam -> konversi ke searah jarum jam
        $angle = 360 - $degrees;
        if (in_array($ext, ['png', 'webp', 'gif'], true)) {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
            $rotated = imagerotate($img, $angle, $transparent);
            imagealphablending($rotated, false);
            imagesavealpha($rotated, true);
        } else {
            $rotated = imagerotate($img, $angle, 0);
        }
        imagedestroy($img);

        // Tulis ke file sementara dulu, baru ganti file asli (tidak ada file setengah jadi kalau gagal).
        $tmp = $fullPath . '.rot' . uniqid();
        $saved = match ($ext) {
            'jpg', 'jpeg' => imagejpeg($rotated, $tmp, 90),
            'png'         => imagepng($rotated, $tmp),
            'gif'         => imagegif($rotated, $tmp),
            'webp'        => imagewebp($rotated, $tmp, 90),
        };
        imagedestroy($rotated);

        if (!$saved || !file_exists($tmp)) {
            @unlink($tmp);
            return response()->json(['message' => 'Gagal menyimpan gambar.'], 500);
        }
        @chmod($tmp, fileperms($fullPath) & 0777);
        if (!@rename($tmp, $fullPath)) {
            @unlink($tmp);
            return response()->json(['message' => 'Gagal mengganti file.'], 500);
        }
        clearstatcache(true, $fullPath);

        Log::info("DRMS foto diputar {$degrees}° oleh user {$user->id}: {$path}");

        return response()->json(['ok' => true]);
    }

    /** Hanya admin DRMS dan superadmin yang boleh menyimpan rotasi. */
    private function canRotate($user): bool
    {
        return $user->isDrmsSuperAdmin() || $user->isDrmsAdmin();
    }

    /**
     * Path absolut file di storage/app/private, dengan pengaman path traversal.
     * Abort 404 kalau path mencurigakan atau file tidak ada.
     */
    private function resolveFullPath(string $path): string
    {
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0") || str_starts_with($path, '/')) {
            abort(404);
        }

        app(\App\Services\FileCacheService::class)->pastikanAda('private/' . $path);

        $base = realpath(storage_path('app/private'));
        $full = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;

        if (!$base || !$full || strpos($full, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($full)) {
            abort(404);
        }

        return $full;
    }

    /**
     * Aturan akses foto/file DRMS. User dengan dua peran (admin sekaligus driver) cukup lolos
     * salah satu aturan. Selain yang diatur di sini -> 403.
     */
    private function authorizeImageAccess($user, $path)
    {
        if ($user->isDrmsSuperAdmin()) {
            return;
        }

        $path = (string) $path;
        if ($path === '') {
            abort(403);
        }

        // Log BBM: pemilik log, atau admin BU kendaraan / BU driver (aturan ada di model).
        // Ambil semua log yang memakai path ini, bukan first().
        $fuelLogs = FuelLog::with('vehicle', 'driver')
            ->where(function ($q) use ($path) {
                $q->where('receipt_file', $path)
                  ->orWhere('photo_dashboard_before', $path)
                  ->orWhere('photo_dashboard_after', $path);
            })->get();
        foreach ($fuelLogs as $log) {
            if ($log->photosViewableBy($user)) return;
        }

        // Satu foto log perjalanan bisa dipakai beberapa log (photo_after trip lama
        // dipinjam jadi photo_before trip berikutnya), jadi semua log dicek.
        $tripLogs = TripLog::with('request.requester.drmsProfile')
            ->where(function ($q) use ($path) {
                $q->where('photo_before', $path)
                  ->orWhere('photo_after', $path)
                  ->orWhere('photo_fuel_receipt', $path);
            })->get();

        $buId = $user->drmsProfile->business_unit_id ?? null;
        if ($user->isDrmsAdmin() && $buId && $this->adminCanView($user, $path, $buId, $tripLogs)) {
            return;
        }

        $driverId = $user->driver->id ?? null;
        if ($driverId && $this->driverCanView($path, $driverId, $tripLogs)) {
            return;
        }

        abort(403);
    }

    /** Admin DRMS (bukan superadmin): file yang terkait BU-nya. */
    private function adminCanView($user, string $path, $buId, $tripLogs): bool
    {
        // a. Log perjalanan: BU permintaan (kalau kosong, BU requester).
        foreach ($tripLogs as $log) {
            $requestBu = $log->request->current_business_unit_id
                ?? $log->request->requester->drmsProfile->business_unit_id
                ?? null;
            if ($requestBu && (int) $requestBu === (int) $buId) return true;
        }

        $byVehicleBu = fn($q) => $q->where('business_unit_id', $buId);

        // b. Struk pengeluaran driver (tol/parkir/dll): BU driver pemilik entri.
        if (ExpenseReport::where('receipt_file', $path)
            ->whereHas('driver', fn($q) => $q->where('business_unit_id', $buId))->exists()) return true;

        // c. Struk di pengajuan reimburse: BU pengajuan.
        if (ReimbursementItem::where('receipt_file', $path)
            ->whereHas('reimbursement', fn($q) => $q->visibleTo($user))->exists()) return true;

        // d. Invoice servis / perbaikan kendaraan BU-nya.
        if (ServiceSchedule::where('invoice_file', $path)->whereHas('vehicle', $byVehicleBu)->exists()) return true;
        if (Repair::where('invoice_file', $path)->whereHas('vehicle', $byVehicleBu)->exists()) return true;

        // e. STNK / pajak / asuransi kendaraan BU-nya.
        return VehicleDocument::where(function ($q) use ($path) {
                $q->where('stnk_file', $path)
                  ->orWhere('tax_file', $path)
                  ->orWhere('insurance_file', $path);
            })->whereHas('vehicle', $byVehicleBu)->exists();
    }

    /** Driver: hanya file miliknya sendiri (log BBM sudah dicek lewat FuelLog::photosViewableBy). */
    private function driverCanView(string $path, $driverId, $tripLogs): bool
    {
        foreach ($tripLogs as $log) {
            if ($log->request && (int) $log->request->driver_id === (int) $driverId) return true;
        }

        return ExpenseReport::where('receipt_file', $path)->where('driver_id', $driverId)->exists();
    }
}
