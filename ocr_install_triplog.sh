#!/usr/bin/env bash
# =============================================================================
#  PATCH TAMBAHAN: Log Perjalanan versi OCR  ->  /drms/driver/ocr_trip_log/{id}/create
#  Halaman lama (/drms/driver/trip-log/{id}/create) TIDAK diubah.
#
#  Syarat: ocr_install.sh (halaman BBM OCR) sudah terpasang lebih dulu.
#  Jalankan SEKALI dari folder proyek Laravel (yang berisi file "artisan"):
#      bash ocr_install_triplog.sh
#  Opsi:  --yes          jangan tanya konfirmasi
#         --no-artisan   lewati optimize:clear / route:list
#
#  Tidak ada migrasi dan tidak ada perubahan .env.
#  Batalkan:  bash <folder-backup>/ocr_rollback_triplog.sh   (alamatnya dicetak di akhir)
#  Urutan batal: batalkan patch ini DULU, baru ocr_rollback.sh milik halaman BBM.
# =============================================================================
set -euo pipefail

ASSUME_YES=0; NO_ARTISAN=0
for a in "$@"; do
  case "$a" in
    --yes)        ASSUME_YES=1 ;;
    --no-artisan) NO_ARTISAN=1 ;;
    *) echo "Argumen tidak dikenal: $a"; exit 2 ;;
  esac
done

ROOT="$(pwd)"
say() { printf '%s\n' "$*"; }
die() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

# ---------------------------------------------------------------- 1. pemeriksaan awal
for f in artisan routes/web.php bootstrap/app.php app/Http/Controllers/Drms/DriverTripLogController.php resources/views/drms/drivers/trip_log_form.blade.php; do
  [ -e "$f" ] || die "$f tidak ditemukan. Jalankan dari folder proyek (yang berisi artisan)."
done
command -v php >/dev/null || die "php tidak ada di PATH."
grep -qF "OCR-BEGIN" routes/web.php || die "patch OCR halaman BBM belum terpasang (tidak ada penanda OCR-BEGIN). Jalankan ocr_install.sh dulu."
[ -e app/Http/Controllers/Drms/Ocr_JobController.php ] || die "Ocr_JobController.php tidak ada. Jalankan ocr_install.sh dulu."
if grep -qF "OCR-TRIP-BEGIN" routes/web.php; then
  die "patch Log Perjalanan OCR sudah terpasang (ada penanda OCR-TRIP-BEGIN). Untuk membatalkan jalankan ocr_rollback_triplog.sh di folder backup."
fi
grep -qF 'use App\Http\Controllers\Drms\DriverTripLogController;' routes/web.php || die "baris 'use ...Drms\\DriverTripLogController;' tidak ada di routes/web.php (struktur berbeda dari yang diperkirakan)."
grep -qF -e "->name('driver.trip.log.store');" routes/web.php || die "route driver.trip.log.store tidak ditemukan di routes/web.php (struktur berbeda dari yang diperkirakan)."

NEWFILES=(
  "app/Http/Controllers/Drms/Ocr_TripLogController.php"
  "resources/views/drms/ocr_trip_log/create.blade.php"
)
for f in "${NEWFILES[@]}"; do
  [ ! -e "$f" ] || die "$f sudah ada. Installer tidak menimpa file."
done

# ---------------------------------------------------------------- 2. folder backup (di LUAR repo)
TS="$(date +%Y%m%d_%H%M%S)"
BKROOT="${OCR_BACKUP_DIR:-$(dirname "$ROOT")/ocr_backup_$(basename "$ROOT")}"
BK="$BKROOT/triplog_$TS"
mkdir -p "$BK" 2>/dev/null || { BK="${TMPDIR:-/tmp}/ocr_backup_$(basename "$ROOT")/triplog_$TS"; mkdir -p "$BK"; }
cp routes/web.php "$BK/web.php.bak"
printf '%s\n' "$ROOT" > "$BK/project_root.txt"
: > "$BK/created_files.txt"
say "Backup: $BK"

# ---------------------------------------------------------------- 3. skrip bantu (patch & rollback)
cat > "$BK/patch_routes.php" <<'__OCR_PHP_PATCH__'
<?php
function load($p) { $s = @file_get_contents($p); if ($s === false) { fwrite(STDERR, "baca gagal: $p\n"); exit(1); } return $s; }

$web = load('routes/web.php'); $eol = strpos($web, "\r\n") !== false ? "\r\n" : "\n"; $lw = explode($eol, $web);
$useAnchor   = 'use App\Http\Controllers\Drms\DriverTripLogController;';
$routeAnchor = "->name('driver.trip.log.store');";
$u = []; $r = [];
foreach ($lw as $i => $l) {
    if (trim($l) === $useAnchor)   $u[] = $i;
    if (trim($l) === $routeAnchor) $r[] = $i;
}
if (count($u) !== 1 || count($r) !== 1 || $r[0] < 1) { fwrite(STDERR, "anchor routes/web.php tidak unik (use=".count($u).", route=".count($r).")\n"); exit(1); }
preg_match('/^(\s*)/', $lw[$r[0] - 1], $m); $in = $m[1];   // indentasi baris Route::post sebelum ->name(...)
$block = [
    $in . '// OCR-TRIP-BEGIN (Log Perjalanan versi OCR; halaman lama tidak diubah)',
    $in . "Route::get('/ocr_trip_log/{requestId}/create', [Ocr_TripLogController::class, 'create'])->name('ocr_trip_log.create');",
    $in . "Route::post('/ocr_trip_log/{requestId}/store', [Ocr_TripLogController::class, 'store'])->name('ocr_trip_log.store');",
    $in . '// OCR-TRIP-END',
];
array_splice($lw, $r[0] + 1, 0, $block);   // route dulu (indeks lebih besar)
array_splice($lw, $u[0] + 1, 0, ['use App\Http\Controllers\Drms\Ocr_TripLogController; // OCR-TRIP']);
file_put_contents('routes/web.php', implode($eol, $lw));
echo "routes dipatch\n";
__OCR_PHP_PATCH__

cat > "$BK/strip_routes.php" <<'__OCR_PHP_STRIP__'
<?php
// usage: php strip_routes.php <folder-backup>   (hanya menghapus penanda OCR-TRIP; patch BBM tidak tersentuh)
$bk = rtrim($argv[1] ?? '', '/');
$p = 'routes/web.php';
if (!is_file($p)) exit(0);
$s = file_get_contents($p); $eol = strpos($s, "\r\n") !== false ? "\r\n" : "\n";
$out = []; $skip = false;
foreach (explode($eol, $s) as $l) {
    if (strpos($l, '// OCR-TRIP-BEGIN') !== false) { $skip = true; continue; }
    if ($skip) { if (strpos($l, '// OCR-TRIP-END') !== false) $skip = false; continue; }
    if (preg_match('#;\s*// OCR-TRIP\s*$#', $l)) continue;
    $out[] = $l;
}
$new = rtrim(implode($eol, $out)) . $eol;
$orig = is_file("$bk/web.php.bak") ? file_get_contents("$bk/web.php.bak") : null;
if ($orig !== null && rtrim($orig) === rtrim($new)) { $new = $orig; }   // kembalikan byte persis
file_put_contents($p, $new);
echo "dibersihkan: $p\n";
__OCR_PHP_STRIP__

cat > "$BK/ocr_rollback_triplog.sh" <<'__OCR_ROLLBACK__'
#!/usr/bin/env bash
# Membatalkan patch Log Perjalanan OCR: bersihkan route, hapus file baru. Patch halaman BBM tidak disentuh.
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cat "$HERE/project_root.txt")"
cd "$ROOT" || { echo "folder proyek tidak ditemukan: $ROOT"; exit 1; }
echo "== Rollback Log Perjalanan OCR di $ROOT"
php "$HERE/strip_routes.php" "$HERE"
while IFS= read -r f; do
  [ -n "$f" ] || continue
  rm -f -- "$f"
  d="$(dirname "$f")"
  while [ "$d" != "." ] && [ "$d" != "/" ] && rmdir "$d" 2>/dev/null; do d="$(dirname "$d")"; done
done < "$HERE/created_files.txt"
echo "file baru dihapus"
if [ -f "$HERE/artisan_used" ]; then php artisan optimize:clear >/dev/null 2>&1 && echo "cache dibersihkan"; fi
php -l routes/web.php | head -1
echo "Selesai."
__OCR_ROLLBACK__
chmod +x "$BK/ocr_rollback_triplog.sh"

rollback_now() { say "--- membatalkan otomatis ---"; bash "$BK/ocr_rollback_triplog.sh" || true; }

# ---------------------------------------------------------------- 4. tulis file baru
put() { local f="$1"; mkdir -p "$(dirname "$f")"; cat > "$f"; echo "$f" >> "$BK/created_files.txt"; say "  + $f"; }
say "Menulis file baru..."
put "app/Http/Controllers/Drms/Ocr_TripLogController.php" <<'__OCR_FILE_1__'
<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman Log Perjalanan versi OCR. Halaman lama tidak disentuh: data form diambil dari
 * DriverTripLogController@create dan penyimpanan didelegasikan ke DriverTripLogController@store
 * (cek driver, batas hari, kunci verifikasi, kompres foto, status draft/kirim semuanya sama).
 */
class Ocr_TripLogController extends Controller
{
    public function create($requestId)
    {
        $result = app(DriverTripLogController::class)->create($requestId);

        if ($result instanceof View) {
            return view('drms.ocr_trip_log.create', $result->getData());
        }

        return $this->keepOnOcrPage($result);
    }

    public function store(Request $request, $requestId)
    {
        return $this->keepOnOcrPage(app(DriverTripLogController::class)->store($request, $requestId));
    }

    /** Redirect ke halaman log lama -> arahkan ke halaman OCR (pesan flash ikut terbawa). */
    private function keepOnOcrPage($response)
    {
        if ($response instanceof RedirectResponse
            && preg_match('#/driver/trip-log/(\d+)/create$#', $response->getTargetUrl(), $m)) {
            return redirect()->route('drms.ocr_trip_log.create', $m[1]);
        }

        return $response;
    }
}
__OCR_FILE_1__

put "resources/views/drms/ocr_trip_log/create.blade.php" <<'__OCR_FILE_2__'
@extends('layouts.app_car_drive_sidebar')

@section('content')
<div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow">
    <h1 class="text-2xl font-bold mb-1">📝 Log Perjalanan</h1>
    <p class="text-xs text-blue-700 mb-2">Versi baca otomatis (OCR): odometer dari foto speedometer terisi sebagai saran, mohon diperiksa.</p>
    <p class="text-gray-600 mb-6">No. Request: <strong>{{ $request->request_no }}</strong> &nbsp;|&nbsp; Driver: {{ $request->driver->name ?? '-' }}</p>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @php
        $isLocked = false;
        $lockMessage = '';
        if ($log) {
            if ($log->is_verified) {
                $isLocked = true;
                $lockMessage = '✅ Log sudah diverifikasi, tidak dapat diubah.';
            } elseif ($log->is_submitted && !$log->is_verified && !$log->needsRevision()) {
                $isLocked = true;
                $lockMessage = '⏳ Log sedang menunggu verifikasi admin, tidak dapat diubah.';
            } elseif ($log->needsRevision()) {
                if ($log->revision_requested_at && \Carbon\Carbon::now()->diffInDays($log->revision_requested_at) >= 7) {
                    $isLocked = true;
                    $lockMessage = '⛔ Batas waktu revisi 7 hari telah lewat. Log tidak dapat diperbaiki lagi.';
                }
            }
        }
    @endphp

    @if($isLocked)
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6 rounded">
            <p class="text-sm text-yellow-700">{{ $lockMessage }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('drms.ocr_trip_log.store', $request->id) }}" enctype="multipart/form-data">
        @csrf

        {{-- ODOMETER --}}
        <div class="bg-gray-50 p-4 rounded-xl mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">📟 Odometer</h3>
            @php
                // Start (km) diambil otomatis dari odometer_finish trip sebelumnya (kendaraan yang sama)
                // supaya driver tidak perlu input ulang data yang sama (double input).
                $startValue = old('odometer_start', $log->odometer_start ?? $previousOdometerFinish ?? null);
                $startIsAuto = !($log->odometer_start ?? null) && !old('odometer_start') && $previousOdometerFinish !== null;
            @endphp
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-gray-500">
                        Start (km) <span class="text-red-500">*</span>
                        @if($startIsAuto)
                            <span class="text-emerald-600">(otomatis dari trip sebelumnya)</span>
                        @endif
                    </label>
                    <input type="number" name="odometer_start" value="{{ $startValue }}"
                           class="w-full border-0 border-b-2 border-gray-300 focus:border-blue-500 bg-transparent px-0 py-1 text-lg {{ $startIsAuto ? 'text-gray-500 bg-gray-100' : '' }}"
                           min="0" step="any" placeholder="0" required
                           {{ $isLocked ? 'disabled' : '' }}
                           {{ ($startIsAuto && !$isLocked) ? 'readonly' : '' }}>
                    @if(!$startIsAuto && !$previousOdometerFinish && !($log->odometer_start ?? null))
                        <p class="text-xs text-gray-400 mt-1">Belum ada data trip sebelumnya untuk kendaraan ini, silakan isi manual.</p>
                    @endif
                </div>
                <div>
                    <label class="block text-xs text-gray-500">Finish (km) <span class="text-red-500">*</span></label>
                    <input type="number" name="odometer_finish" value="{{ old('odometer_finish', $log->odometer_finish ?? '') }}"
                           class="w-full border-0 border-b-2 border-gray-300 focus:border-blue-500 bg-transparent px-0 py-1 text-lg" 
                           min="0" step="any" placeholder="0" required {{ $isLocked ? 'disabled' : '' }}>
                </div>
            </div>
        </div>

        {{-- FOTO SPEEDOMETER --}}
        <div class="bg-gray-50 p-4 rounded-xl mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">📸 Foto Speedometer</h3>
            @php
                // Foto Sebelum diambil otomatis dari foto Sesudah trip sebelumnya
                // (kendaraan yang sama), supaya driver tidak perlu foto ulang
                // speedometer yang posisinya sama dengan akhir trip sebelumnya.
                $photoBeforeExisting = $log->photo_before ?? null;
                $photoBeforeIsAuto = !$photoBeforeExisting && $previousPhotoAfter;
                $photoBeforeDisplay = $photoBeforeExisting ?: $previousPhotoAfter;
            @endphp
            <div class="grid grid-cols-2 gap-4">
                <div class="camera-card" onclick="{{ $isLocked ? '' : "document.getElementById('photo_before').click()" }}">
                    <div class="bg-white rounded-xl p-4 text-center shadow-sm hover:shadow-md transition cursor-pointer border-2 border-dashed border-gray-300 hover:border-blue-400 {{ $isLocked ? 'opacity-60 cursor-not-allowed' : '' }}">
                        <div class="text-5xl text-gray-400 mb-2">📷</div>
                        <p class="text-sm font-medium text-gray-600">
                            Ambil Sebelum
                            @if($photoBeforeIsAuto)
                                <br><span class="text-xs text-emerald-600">(otomatis dari trip sebelumnya, klik untuk ganti)</span>
                            @endif
                        </p>
                        <input type="file" name="photo_before" id="photo_before" accept="image/*" capture="environment" class="hidden" onchange="handleFile(this, 'preview_before')" {{ $isLocked ? 'disabled' : '' }}>
                        <div id="preview_before" class="mt-2">
                            @if($photoBeforeDisplay)
                                <img src="{{ route('drms.private.image', $photoBeforeDisplay) }}" class="w-full h-20 object-cover rounded-lg">
                            @endif
                        </div>
                    </div>
                </div>
                <div class="camera-card" onclick="{{ $isLocked ? '' : "document.getElementById('photo_after').click()" }}">
                    <div class="bg-white rounded-xl p-4 text-center shadow-sm hover:shadow-md transition cursor-pointer border-2 border-dashed border-gray-300 hover:border-blue-400 {{ $isLocked ? 'opacity-60 cursor-not-allowed' : '' }}">
                        <div class="text-5xl text-gray-400 mb-2">📷</div>
                        <p class="text-sm font-medium text-gray-600">Ambil Sesudah</p>
                        <input type="file" name="photo_after" id="photo_after" accept="image/*" capture="environment" class="hidden" onchange="handleFile(this, 'preview_after')" {{ $isLocked ? 'disabled' : '' }}>
                        <div id="preview_after" class="mt-2">
                            @if($log && $log->photo_after)
                                <img src="{{ route('drms.private.image', $log->photo_after) }}" class="w-full h-20 object-cover rounded-lg">
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- CATATAN --}}
        <div class="bg-gray-50 p-4 rounded-xl mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">📝 Catatan</h3>
            <textarea name="notes" rows="3" class="w-full border-0 border-b-2 border-gray-300 focus:border-blue-500 bg-transparent px-0 py-1 resize-none" placeholder="Tambahkan catatan jika perlu..." {{ $isLocked ? 'disabled' : '' }}>{{ old('notes', $log->notes ?? '') }}</textarea>
        </div>

        {{-- TOMBOL AKSI --}}
        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mt-8">
            <a href="{{ route('drms.driver.dashboard') }}" class="text-gray-600 hover:text-gray-800">← Kembali</a>
            @if(!$isLocked)
                <div class="flex flex-wrap gap-3">
                    <button type="submit" name="submit" value="0" formnovalidate class="px-6 py-3 bg-yellow-400 text-white rounded-full font-semibold shadow-md hover:bg-yellow-500 transition">
                        💾 Simpan Draft
                    </button>
                    <button type="submit" name="submit" value="1" class="px-6 py-3 bg-green-500 text-white rounded-full font-semibold shadow-md hover:bg-green-600 transition">
                        {{ $log && $log->needsRevision() ? '📤 Kirim Ulang' : '📤 Kirim ke Admin' }}
                    </button>
                </div>
            @else
                <span class="text-sm text-gray-400 italic">Form terkunci</span>
            @endif
        </div>
    </form>
</div>

<script>
    function handleFile(input, previewId) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            // OCR: baca foto yang baru dipilih (lihat script OCR di bawah)
            if (window.ocr_trip_photo) { window.ocr_trip_photo(input.id, file); }
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById(previewId).innerHTML = `<img src="${e.target.result}" class="w-full h-20 object-cover rounded-lg">`;
            };
            reader.readAsDataURL(file);
        }
    }
</script>
{{-- ===================================================================================
     OCR Log Perjalanan: baca foto speedometer -> isi odometer sebagai SARAN.
     Driver tetap memeriksa dan boleh mengubah. Tidak mengubah alur simpan.
     =================================================================================== --}}
<script>
(function () {
    var OCR_URL_STORE = @json(route('drms.ocr_jobs.store'));
    var OCR_URL_SHOW  = @json(route('drms.ocr_jobs.show', ['id' => '__ID__']));
    var OCR_POLL_MS   = 3000;
    var OCR_MAX_POLL  = 20;      // 20 x 3 detik = 60 detik, lewat itu isi manual
    var BIG_JUMP      = 3000;    // selisih km finish - start di atas ini diberi peringatan

    function field(name) { return document.querySelector('input[name="' + name + '"]'); }
    function csrf() { var t = document.querySelector('input[name="_token"]'); return t ? t.value : ''; }
    function fmt(n) { return Number(n).toLocaleString('id-ID'); }
    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    function hint(anchor, text, tone) {
        if (!anchor) return;
        var key = 'ocr-hint-' + (anchor.name || anchor.id || 'x');
        var p = document.querySelector('[data-ocr-hint="' + key + '"]');
        if (!p) {
            p = document.createElement('p');
            p.setAttribute('data-ocr-hint', key);
            anchor.insertAdjacentElement('afterend', p);
        }
        p.className = 'text-xs mt-1 font-medium ' + (tone === 'warn' ? 'text-amber-700' : (tone === 'bad' ? 'text-red-600' : 'text-blue-700'));
        p.textContent = text;
    }

    function mark(input) {
        input.classList.add('bg-amber-50');
        input.addEventListener('input', function () { input.classList.remove('bg-amber-50'); }, { once: true });
    }

    // Kecilkan foto sebelum dikirim (maks 1280 px) supaya cepat di jaringan seluler
    function shrink(file) {
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                try {
                    var max = 1280, w = img.naturalWidth, h = img.naturalHeight;
                    var s = Math.min(1, max / Math.max(w, h));
                    var c = document.createElement('canvas');
                    c.width = Math.round(w * s); c.height = Math.round(h * s);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    c.toBlob(function (b) { URL.revokeObjectURL(url); resolve(b || file); }, 'image/jpeg', 0.8);
                } catch (e) { URL.revokeObjectURL(url); resolve(file); }
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    // Kirim foto -> tunggu hasil (maks 60 detik). Mengembalikan {status, result, id}
    async function run(file) {
        try {
            var blob = await shrink(file);
            var fd = new FormData();
            fd.append('image', blob, 'ocr.jpg');
            fd.append('kind', 'odometer');
            var r = await fetch(OCR_URL_STORE, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                body: fd
            });
            if (!r.ok) return { status: 'failed' };
            var id = (await r.json()).id;
            for (var i = 0; i < OCR_MAX_POLL; i++) {
                await sleep(OCR_POLL_MS);
                var s = await (await fetch(OCR_URL_SHOW.replace('__ID__', id), { headers: { 'Accept': 'application/json' } })).json();
                if (s.status === 'done' || s.status === 'failed') { s.id = id; return s; }
            }
            return { status: 'timeout', id: id };
        } catch (e) {
            return { status: 'failed' };
        }
    }

    // Simpan id job di form (untuk pembelajaran nanti). Field tambahan diabaikan server (only()).
    function rememberJob(name, id) {
        if (!id) return;
        var form = field('odometer_start').closest('form');
        var inp = form.querySelector('input[name="' + name + '"]');
        if (!inp) { inp = document.createElement('input'); inp.type = 'hidden'; inp.name = name; form.appendChild(inp); }
        inp.value = id;
    }

    function failedText(s) {
        return s.status === 'timeout'
            ? 'Foto belum terbaca otomatis (terlalu lama). Isi manual.'
            : 'Foto tidak terbaca otomatis. Isi manual.';
    }

    // Pilih angka dari kandidat OCR; kalau ada batas bawah, utamakan yang >= batas itu
    function pick(res, min) {
        var c = (res.candidates || []).filter(function (x) { return typeof x.value === 'number'; });
        if (min !== null && !isNaN(min)) {
            var ok = c.find(function (x) { return x.value >= min; });
            if (ok) return ok.value;
        }
        return res.value;
    }

    async function onBefore(file) {
        var start = field('odometer_start');
        if (!start || start.disabled) return;
        hint(start, 'Membaca foto…');
        var s = await run(file);
        rememberJob('ocr_job_photo_before', s.id);
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) { hint(start, failedText(s), 'warn'); return; }

        var val = res.value;
        if (!start.value) {
            start.value = val; mark(start);
            hint(start, 'Terbaca otomatis dari foto: ' + fmt(val) + ' km. Periksa, ubah jika salah.');
        } else if (Number(start.value) !== val) {
            hint(start, 'Foto terbaca ' + fmt(val) + ' km, sedangkan Start di form ' + fmt(start.value) + ' km. Periksa lagi.', 'warn');
        } else {
            hint(start, 'Sesuai dengan foto (' + fmt(val) + ' km).');
        }
    }

    async function onAfter(file) {
        var finish = field('odometer_finish');
        if (!finish || finish.disabled) return;
        hint(finish, 'Membaca foto…');
        var s = await run(file);
        rememberJob('ocr_job_photo_after', s.id);
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) { hint(finish, failedText(s), 'warn'); return; }

        var startVal = parseInt((field('odometer_start') || {}).value || '', 10);
        var val = pick(res, startVal);

        if (!isNaN(startVal) && val < startVal) {
            hint(finish, 'Foto terbaca ' + fmt(val) + ' km, lebih kecil dari Start (' + fmt(startVal) + '). Periksa foto, isi manual.', 'bad');
            return;
        }
        if (!finish.value) {
            finish.value = val; mark(finish);
            hint(finish, 'Terbaca otomatis dari foto: ' + fmt(val) + ' km. Periksa, ubah jika salah.');
        } else if (Number(finish.value) !== val) {
            hint(finish, 'Foto terbaca ' + fmt(val) + ' km, isian Anda ' + fmt(finish.value) + ' km. Periksa lagi.', 'warn');
        } else {
            hint(finish, 'Sesuai dengan foto (' + fmt(val) + ' km).');
        }
        if (!isNaN(startVal) && (val - startVal) > BIG_JUMP) {
            hint(finish, 'Selisih ' + fmt(val - startVal) + ' km dari Start sangat besar. Pastikan angkanya benar.', 'warn');
        }
    }

    // Titik masuk dari handleFile (satu kali per foto yang dipilih)
    window.ocr_trip_photo = function (id, file) {
        if (!file || !file.type || file.type.indexOf('image/') !== 0) return;
        if (id === 'photo_before') onBefore(file);
        else if (id === 'photo_after') onAfter(file);
    };
})();
</script>

@endsection
__OCR_FILE_2__


# ---------------------------------------------------------------- 5. patch routes
say "Mem-patch routes..."
php "$BK/patch_routes.php" || { rollback_now; die "patch routes gagal (tidak ada perubahan yang tersisa)."; }

# ---------------------------------------------------------------- 6. cek sintaks
BAD=0
for f in "${NEWFILES[@]}" routes/web.php; do
  case "$f" in *.php) php -l "$f" >/dev/null 2>&1 || { say "  SINTAKS ERROR: $f"; BAD=1; } ;; esac
done
[ "$BAD" -eq 0 ] || { rollback_now; die "ada file dengan sintaks error. Semua dibatalkan."; }
say "Sintaks PHP: OK"

# ---------------------------------------------------------------- 7. artisan
if [ "$NO_ARTISAN" -eq 1 ]; then
  say "Lewati artisan (--no-artisan). Jalankan sendiri: php artisan optimize:clear"
else
  touch "$BK/artisan_used"
  php artisan optimize:clear >/dev/null 2>&1 || { rollback_now; die "artisan gagal memuat aplikasi (kemungkinan route/kode error). Semua dibatalkan."; }
  CNT="$(php artisan route:list --path=ocr_trip_log --json 2>/dev/null | php -r 'echo count((array) json_decode(stream_get_contents(STDIN), true));' 2>/dev/null || echo 0)"
  if [ "$CNT" = "2" ]; then say "Route Log Perjalanan OCR terdaftar: 2 dari 2"; else say "PERINGATAN: route terdeteksi $CNT (diharapkan 2). Cek: php artisan route:list --path=ocr_trip_log"; fi
fi

say ""
say "================ SELESAI ================"
say "Halaman baru : /drms/driver/ocr_trip_log/{id}/create   (contoh: /drms/driver/ocr_trip_log/1585/create)"
say "Halaman lama : /drms/driver/trip-log/{id}/create       (tidak diubah)"
say "Worker/token : memakai yang sama dengan halaman BBM OCR"
say "BATALKAN     : bash $BK/ocr_rollback_triplog.sh"
