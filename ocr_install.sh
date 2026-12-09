#!/usr/bin/env bash
# =============================================================================
#  PATCH OCR untuk kpn-ga-portal  -  halaman baru /drms/ocr_fuel_logs/create
#  Halaman lama (/drms/fuel-logs/...) TIDAK diubah.
#
#  Jalankan SEKALI dari folder proyek Laravel (yang berisi file "artisan"):
#      bash ocr_install.sh local            # laptop / server lokal
#      bash ocr_install.sh cloud            # hosting
#  Opsi:  --yes          jangan tanya konfirmasi
#         --no-artisan   lewati migrate / optimize:clear / route:list
#
#  Batalkan semuanya:
#      bash <folder-backup>/ocr_rollback.sh        (alamatnya dicetak di akhir)
# =============================================================================
set -euo pipefail

ORIGIN=""; ASSUME_YES=0; NO_ARTISAN=0
for a in "$@"; do
  case "$a" in
    local|cloud)  ORIGIN="$a" ;;
    --yes)        ASSUME_YES=1 ;;
    --no-artisan) NO_ARTISAN=1 ;;
    *) echo "Argumen tidak dikenal: $a"; exit 2 ;;
  esac
done
[ -n "$ORIGIN" ] || { echo "Pakai: bash ocr_install.sh local|cloud [--yes] [--no-artisan]"; exit 2; }

ROOT="$(pwd)"
MIGRATION="database/migrations/2026_12_09_000001_create_ocr_jobs_table.php"
say() { printf '%s\n' "$*"; }
die() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

# ---------------------------------------------------------------- 1. pemeriksaan awal
for f in artisan routes/web.php routes/api.php bootstrap/app.php app/Http/Controllers/Drms/FuelLogController.php; do
  [ -e "$f" ] || die "$f tidak ditemukan. Jalankan dari folder proyek (yang berisi artisan)."
done
command -v php >/dev/null || die "php tidak ada di PATH."
grep -qF "'ga.agent'" bootstrap/app.php || die "middleware 'ga.agent' tidak ditemukan di bootstrap/app.php."
if grep -qF "OCR-BEGIN" routes/web.php routes/api.php; then
  die "OCR sudah terpasang (ada penanda OCR-BEGIN di routes). Untuk membatalkan jalankan ocr_rollback.sh di folder backup."
fi
grep -qF 'use App\Http\Controllers\Drms\FuelLogController;' routes/web.php || die "baris 'use ...Drms\\FuelLogController;' tidak ada di routes/web.php (struktur berbeda dari yang diperkirakan)."
grep -qF "Route::patch('fuel-logs/{fuel_log}', [FuelLogController::class, 'update']);" routes/web.php || die "route fuel-logs.update tidak ditemukan di routes/web.php (struktur berbeda dari yang diperkirakan)."

NEWFILES=(
  "app/Models/Ocr_Job.php"
  "app/Http/Controllers/Api/Ocr_AgentController.php"
  "app/Http/Controllers/Drms/Ocr_JobController.php"
  "app/Http/Controllers/Drms/Ocr_FuelLogController.php"
  "config/ocr.php"
  "$MIGRATION"
  "resources/views/drms/ocr_fuel_logs/create.blade.php"
)
for f in "${NEWFILES[@]}"; do
  [ ! -e "$f" ] || die "$f sudah ada. Installer tidak menimpa file."
done

# ---------------------------------------------------------------- 2. folder backup (di LUAR repo)
TS="$(date +%Y%m%d_%H%M%S)"
BKROOT="${OCR_BACKUP_DIR:-$(dirname "$ROOT")/ocr_backup_$(basename "$ROOT")}"
BK="$BKROOT/$TS"
mkdir -p "$BK" 2>/dev/null || { BK="${TMPDIR:-/tmp}/ocr_backup_$(basename "$ROOT")/$TS"; mkdir -p "$BK"; }
cp routes/api.php "$BK/api.php.bak"
cp routes/web.php "$BK/web.php.bak"
printf '%s\n' "$ROOT" > "$BK/project_root.txt"
: > "$BK/created_files.txt"
say "Backup: $BK"

# ---------------------------------------------------------------- 3. skrip bantu (patch & rollback)
cat > "$BK/patch_routes.php" <<'__OCR_PHP_PATCH__'
<?php
function load($p) { $s = @file_get_contents($p); if ($s === false) { fwrite(STDERR, "baca gagal: $p\n"); exit(1); } return $s; }
function eol_of($s) { return strpos($s, "\r\n") !== false ? "\r\n" : "\n"; }

// ---------- routes/web.php ----------
$web = load('routes/web.php'); $eolW = eol_of($web); $lw = explode($eolW, $web);
$useAnchor   = 'use App\Http\Controllers\Drms\FuelLogController;';
$routeAnchor = "Route::patch('fuel-logs/{fuel_log}', [FuelLogController::class, 'update']);";
$u = []; $r = [];
foreach ($lw as $i => $l) {
    if (trim($l) === $useAnchor)   $u[] = $i;
    if (trim($l) === $routeAnchor) $r[] = $i;
}
if (count($u) !== 1 || count($r) !== 1) { fwrite(STDERR, "anchor routes/web.php tidak unik (use=".count($u).", route=".count($r).")\n"); exit(1); }
preg_match('/^(\s*)/', $lw[$r[0]], $m); $in = $m[1];
$block = [
    $in . '// OCR-BEGIN (halaman baru BBM + OCR; hanya HP, sama seperti halaman lama)',
    $in . "Route::get('ocr_fuel_logs/create', [Ocr_FuelLogController::class, 'create'])->name('ocr_fuel_logs.create');",
    $in . "Route::post('ocr_fuel_logs',       [Ocr_FuelLogController::class, 'store'])->name('ocr_fuel_logs.store');",
    $in . "Route::post('ocr_jobs',            [Ocr_JobController::class, 'store'])->name('ocr_jobs.store');",
    $in . "Route::get('ocr_jobs/{id}',        [Ocr_JobController::class, 'show'])->name('ocr_jobs.show');",
    $in . '// OCR-END',
];
array_splice($lw, $r[0] + 1, 0, $block);   // route dulu (indeks lebih besar)
array_splice($lw, $u[0] + 1, 0, [
    'use App\Http\Controllers\Drms\Ocr_FuelLogController; // OCR',
    'use App\Http\Controllers\Drms\Ocr_JobController; // OCR',
]);
$webNew = implode($eolW, $lw);

// ---------- routes/api.php ----------
$api = load('routes/api.php'); $eolA = eol_of($api); $la = explode($eolA, $api);
$first = null;
foreach ($la as $i => $l) { if (preg_match('/^Route::/', $l)) { $first = $i; break; } }
if ($first === null) { fwrite(STDERR, "routes/api.php tidak punya baris Route::\n"); exit(1); }
$last = null;
for ($i = 0; $i < $first; $i++) { if (preg_match('/^use .+;\s*$/', $la[$i])) $last = $i; }
if ($last === null) { fwrite(STDERR, "routes/api.php tidak punya baris use\n"); exit(1); }
array_splice($la, $last + 1, 0, ['use App\Http\Controllers\Api\Ocr_AgentController; // OCR']);
$apiBlock = implode($eolA, [
    '// OCR-BEGIN (worker OCR di Local Server; token & IP sama dengan GA Agent)',
    "Route::prefix('agent/ocr_jobs')->middleware(['ga.agent', 'throttle:240,1'])->group(function () {",
    "    Route::get('next',         [Ocr_AgentController::class, 'next']);",
    "    Route::get('{id}/image',   [Ocr_AgentController::class, 'image']);",
    "    Route::post('{id}/result', [Ocr_AgentController::class, 'result']);",
    "    Route::post('{id}/fail',   [Ocr_AgentController::class, 'fail']);",
    "});",
    '// OCR-END',
]);
$apiNew = rtrim(implode($eolA, $la)) . $eolA . $eolA . $apiBlock . $eolA;

file_put_contents('routes/web.php', $webNew);
file_put_contents('routes/api.php', $apiNew);
echo "routes dipatch\n";
__OCR_PHP_PATCH__

cat > "$BK/strip_routes.php" <<'__OCR_PHP_STRIP__'
<?php
// usage: php strip_routes.php <folder-backup>
$bk = rtrim($argv[1] ?? '', '/');
foreach (['routes/api.php' => 'api.php.bak', 'routes/web.php' => 'web.php.bak'] as $p => $bak) {
    if (!is_file($p)) continue;
    $s = file_get_contents($p); $eol = strpos($s, "\r\n") !== false ? "\r\n" : "\n";
    $out = []; $skip = false;
    foreach (explode($eol, $s) as $l) {
        if (strpos($l, '// OCR-BEGIN') !== false) { $skip = true; continue; }
        if ($skip) { if (strpos($l, '// OCR-END') !== false) $skip = false; continue; }
        if (preg_match('#;\s*// OCR\s*$#', $l)) continue;
        $out[] = $l;
    }
    $new = rtrim(implode($eol, $out)) . $eol;
    $orig = is_file("$bk/$bak") ? file_get_contents("$bk/$bak") : null;
    // kalau hasilnya sama dengan file asli (selain spasi akhir) -> kembalikan byte persis
    if ($orig !== null && rtrim($orig) === rtrim($new)) { $new = $orig; }
    file_put_contents($p, $new);
    echo "dibersihkan: $p\n";
}
__OCR_PHP_STRIP__

cat > "$BK/ocr_rollback.sh" <<'__OCR_ROLLBACK__'
#!/usr/bin/env bash
# Membatalkan patch OCR: hapus tabel ocr_jobs (jika sempat dimigrasi), bersihkan route & .env,
# hapus file baru. Halaman lama tidak pernah disentuh.   Opsi: --yes
set -uo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cat "$HERE/project_root.txt")"
cd "$ROOT" || { echo "folder proyek tidak ditemukan: $ROOT"; exit 1; }
ASSUME_YES=0; [ "${1:-}" = "--yes" ] && ASSUME_YES=1

echo "== Rollback OCR di $ROOT"

# 1) database
if [ -f "$HERE/migrated" ]; then
  CNT="$(php -r 'chdir($argv[1]); require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo Illuminate\Support\Facades\Schema::hasTable("ocr_jobs") ? Illuminate\Support\Facades\DB::table("ocr_jobs")->count() : "-";' "$ROOT" 2>/dev/null || echo "?")"
  if [ "$CNT" != "-" ]; then
    echo "Tabel ocr_jobs berisi $CNT baris (data trial OCR; tidak menyentuh tabel lain)."
    ANS="y"
    if [ "$ASSUME_YES" -ne 1 ]; then read -r -p "Hapus tabel ocr_jobs? [y/N] " ANS; fi
    if [ "$ANS" = "y" ] || [ "$ANS" = "Y" ]; then
      php -r 'chdir($argv[1]); require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\Schema::dropIfExists("ocr_jobs"); Illuminate\Support\Facades\DB::table("migrations")->where("migration","2026_12_09_000001_create_ocr_jobs_table")->delete(); echo "tabel ocr_jobs dihapus\n";' "$ROOT" || echo "PERINGATAN: gagal menghapus tabel, hapus manual."
    else
      echo "Tabel ocr_jobs DIBIARKAN."
    fi
  fi
fi

# 2) route + .env
php "$HERE/strip_routes.php" "$HERE"
if [ -f .env ]; then sed -i '/^# OCR (patch)$/d;/^OCR_ORIGIN=/d' .env && echo "dibersihkan: .env"; fi

# 3) file baru
while IFS= read -r f; do
  [ -n "$f" ] || continue
  rm -f -- "$f"
  d="$(dirname "$f")"
  while [ "$d" != "." ] && [ "$d" != "/" ] && rmdir "$d" 2>/dev/null; do d="$(dirname "$d")"; done
done < "$HERE/created_files.txt"
echo "file baru dihapus"

# 4) bersihkan cache & cek
if [ -f "$HERE/artisan_used" ]; then php artisan optimize:clear >/dev/null 2>&1 && echo "cache dibersihkan"; fi
php -l routes/web.php | head -1; php -l routes/api.php | head -1
echo "Selesai. Sisa foto percobaan (jika ada): storage/app/private/ocr/ - hapus manual bila perlu."
__OCR_ROLLBACK__
chmod +x "$BK/ocr_rollback.sh"

rollback_now() { say "--- membatalkan otomatis ---"; bash "$BK/ocr_rollback.sh" --yes || true; }

# ---------------------------------------------------------------- 4. tulis file baru
put() { local f="$1"; mkdir -p "$(dirname "$f")"; cat > "$f"; echo "$f" >> "$BK/created_files.txt"; say "  + $f"; }
say "Menulis file baru..."
put "app/Models/Ocr_Job.php" <<'__OCR_FILE_1__'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ocr_Job extends Model
{
    protected $table = 'ocr_jobs';

    protected $fillable = [
        'kind', 'origin', 'user_id', 'vehicle_id', 'context', 'disk', 'image_path',
        'status', 'attempts', 'lease_until', 'result', 'score', 'error',
    ];

    protected $casts = [
        'context'     => 'array',
        'result'      => 'array',
        'lease_until' => 'datetime',
    ];

    // origin otomatis diisi dari OCR_ORIGIN di .env (local / cloud)
    protected static function booted(): void
    {
        static::creating(function ($m) {
            if (empty($m->origin)) {
                $m->origin = config('ocr.origin', 'cloud');
            }
        });
    }
}
__OCR_FILE_1__

put "app/Http/Controllers/Api/Ocr_AgentController.php" <<'__OCR_FILE_2__'
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ocr_Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * API untuk worker OCR di Local Server KPN. Semua panggilan diinisiasi Local (pola sama dengan
 * GaAgentController): ambil job -> unduh foto -> kirim hasil / gagal.
 */
class Ocr_AgentController extends Controller
{
    /** Hanya melayani job milik server ini (database dipakai bersama local & cloud). */
    private function origin(): string
    {
        return (string) config('ocr.origin', 'cloud');
    }

    private function mine(int $id): Ocr_Job
    {
        return Ocr_Job::where('origin', $this->origin())->findOrFail($id);
    }

    public function next()
    {
        $lease  = (int) config('ocr.lease_seconds', 120);
        $max    = (int) config('ocr.max_attempts', 3);
        $origin = $this->origin();

        // job yang lease-nya habis dan percobaan sudah habis -> gagal
        Ocr_Job::where('origin', $origin)
            ->where('status', 'processing')
            ->where('lease_until', '<', now())
            ->where('attempts', '>=', $max)
            ->update(['status' => 'failed', 'error' => 'timeout', 'lease_until' => null]);

        $job = DB::transaction(function () use ($origin, $lease, $max) {
            $job = Ocr_Job::where('origin', $origin)
                ->where(function ($q) {
                    $q->where('status', 'pending')
                      ->orWhere(function ($q2) {
                          $q2->where('status', 'processing')->where('lease_until', '<', now());
                      });
                })
                ->where('attempts', '<', $max)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($job) {
                $job->update([
                    'status'      => 'processing',
                    'lease_until' => now()->addSeconds($lease),
                    'attempts'    => $job->attempts + 1,
                ]);
            }

            return $job;
        });

        if (! $job) {
            return response()->noContent(); // 204
        }

        return response()->json([
            'id'      => $job->id,
            'kind'    => $job->kind,
            'context' => $job->context ?: new \stdClass(),
        ]);
    }

    public function image($id)
    {
        $job = $this->mine((int) $id);
        abort_unless($job->status === 'processing' && $job->image_path, 404);

        return Storage::disk($job->disk)->response($job->image_path);
    }

    public function result(Request $request, $id)
    {
        $data = $request->validate([
            'result' => 'required|array',
            'score'  => 'nullable|numeric|between:0,1',
        ]);

        $job = $this->mine((int) $id);
        if ($job->status !== 'processing') {
            return response()->json(['ok' => false, 'reason' => 'not_processing'], 409);
        }

        $this->dropImage($job);
        $job->update([
            'status'      => 'done',
            'result'      => $data['result'],
            'score'       => $data['score'] ?? null,
            'error'       => null,
            'lease_until' => null,
        ]);

        return response()->json(['ok' => true]);
    }

    public function fail(Request $request, $id)
    {
        $job = $this->mine((int) $id);
        if ($job->status !== 'processing') {
            return response()->json(['ok' => false, 'reason' => 'not_processing'], 409);
        }

        // foto buram/rusak tidak akan membaik kalau diulang -> langsung gagal
        $this->dropImage($job);
        $job->update([
            'status'      => 'failed',
            'error'       => substr((string) $request->input('error'), 0, 500),
            'lease_until' => null,
        ]);

        return response()->json(['ok' => true]);
    }

    /** Foto OCR tidak diperlukan lagi (foto asli ikut tersimpan lewat form fuel-log). */
    private function dropImage(Ocr_Job $job): void
    {
        if ($job->image_path) {
            Storage::disk($job->disk)->delete($job->image_path);
            $job->image_path = null;
        }
    }
}
__OCR_FILE_2__

put "app/Http/Controllers/Drms/Ocr_JobController.php" <<'__OCR_FILE_3__'
<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use App\Models\Drms\FuelLog;
use App\Models\Ocr_Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/** Dipanggil halaman driver: kirim foto ke antrean OCR & cek hasilnya. */
class Ocr_JobController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'image'        => 'required|image|max:10240',
            'kind'         => 'required|in:odometer,receipt',
            'vehicle_id'   => 'nullable|integer|exists:drms_vehicles,id',
            'filling_date' => 'nullable|date',
        ]);

        $kind      = $request->input('kind');
        $vehicleId = $request->input('vehicle_id');

        // Konteks untuk worker: km terakhir kendaraan (dipakai memilih angka yang masuk akal).
        $context = [];
        if ($kind === 'odometer' && $vehicleId) {
            $b = FuelLog::odometerBounds((int) $vehicleId, $request->input('filling_date') ?: now()->toDateString());
            if ($b['min'] !== null) {
                $context['last_km']  = $b['min'];
                $context['max_jump'] = (int) config('ocr.max_km_jump', 5000);
            }
        }

        // kecilkan dulu supaya cepat diunduh worker
        $manager = new ImageManager(new Driver());
        $img  = $manager->read($request->file('image')->getRealPath())
                        ->scaleDown(width: 1600, height: 1600);
        $path = 'ocr/' . Str::uuid() . '.jpg';
        Storage::disk('local')->put($path, (string) $img->toJpeg(80));

        $job = Ocr_Job::create([
            'kind'       => $kind,
            'user_id'    => Auth::id(),
            'vehicle_id' => $vehicleId ?: null,
            'context'    => $context ?: null,
            'disk'       => 'local',
            'image_path' => $path,
        ]);

        return response()->json(['id' => $job->id]);
    }

    public function show($id)
    {
        $job = Ocr_Job::findOrFail($id);
        abort_unless($job->user_id === Auth::id(), 403);

        return response()->json([
            'status' => $job->status,   // pending | processing | done | failed
            'result' => $job->status === 'done' ? $job->result : null,
            'score'  => $job->score,
        ]);
    }
}
__OCR_FILE_3__

put "app/Http/Controllers/Drms/Ocr_FuelLogController.php" <<'__OCR_FILE_4__'
<?php

namespace App\Http\Controllers\Drms;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Halaman BBM versi OCR. Tidak menyentuh halaman lama: data form diambil dari
 * FuelLogController@create, dan penyimpanan didelegasikan ke FuelLogController@store
 * (aturan validasi, kunci odometer, anti submit ganda, kompres foto semuanya sama).
 */
class Ocr_FuelLogController extends Controller
{
    public function create()
    {
        $view = app(FuelLogController::class)->create();

        return view('drms.ocr_fuel_logs.create', $view->getData());
    }

    public function store(Request $request)
    {
        return app(FuelLogController::class)->store($request);
    }
}
__OCR_FILE_4__

put "config/ocr.php" <<'__OCR_FILE_5__'
<?php

return [
    // local = laptop, cloud = hosting. Database dipakai bersama, jadi job hanya dilayani oleh
    // server pemiliknya (foto OCR disimpan di storage masing-masing server).
    'origin' => env('OCR_ORIGIN', 'cloud'),

    // Pola sama dengan GA Agent: job yang diambil worker dikunci sekian detik (lease).
    'lease_seconds' => (int) env('OCR_LEASE_SECONDS', 120),
    'max_attempts'  => (int) env('OCR_MAX_ATTEMPTS', 3),

    // Odometer di luar rentang (km terakhir .. km terakhir + nilai ini) hanya diberi peringatan.
    'max_km_jump' => (int) env('OCR_MAX_KM_JUMP', 5000),
];
__OCR_FILE_5__

put "database/migrations/2026_12_09_000001_create_ocr_jobs_table.php" <<'__OCR_FILE_6__'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocr_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 30);                                // odometer | receipt
            $t->string('origin', 30)->default('cloud');            // local | cloud
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('vehicle_id')->nullable();
            $t->json('context')->nullable();                       // mis. last_km kendaraan
            $t->string('disk', 20)->default('local');
            $t->string('image_path')->nullable();                  // dihapus setelah selesai
            $t->string('status', 15)->default('pending');          // pending|processing|done|failed
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('lease_until')->nullable();
            $t->json('result')->nullable();                        // saran OCR (bukan nilai final)
            $t->decimal('score', 5, 4)->nullable();
            $t->text('error')->nullable();
            $t->timestamps();

            $t->index(['origin', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocr_jobs');
    }
};
__OCR_FILE_6__

put "resources/views/drms/ocr_fuel_logs/create.blade.php" <<'__OCR_FILE_7__'
@extends('layouts.app_car_sidebar')

@section('content')
{{-- Tampilan khusus mobile --}}
<div class="block md:hidden">
    <div class="container mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold mb-1">Pengisian BBM / Listrik</h1>
        <p class="text-xs text-blue-700 mb-4">Versi baca otomatis (OCR): angka dari foto akan terisi sebagai saran, mohon diperiksa.</p>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('drms.ocr_fuel_logs.store') }}"
              method="POST"
              enctype="multipart/form-data"
              class="bg-white p-6 rounded shadow">

            @csrf
            {{-- Token sekali-pakai anti submit ganda (dicek di FuelLogController@store) --}}
            <input type="hidden" name="form_token" value="{{ $formToken ?? '' }}">

            {{-- Kendaraan --}}
            <div class="mb-4 relative">
                <label class="block text-sm font-medium text-gray-700">
                    Kendaraan <span class="text-red-500">*</span>
                </label>

                @php
                    $oldVehicle = old('vehicle_id')
                        ? $vehicles->firstWhere('id', (int) old('vehicle_id'))
                        : null;

                    $oldVehicleLabel = $oldVehicle
                        ? $oldVehicle->plate_number . ' - ' .
                          $oldVehicle->type . ' (' .
                          ($oldVehicle->fuel_type ?: 'Bensin') . ')'
                        : '';
                @endphp

                <input type="text"
                       id="vehicle_search"
                       autocomplete="off"
                       placeholder="Ketik plat nomor / tipe kendaraan..."
                       class="w-full border rounded px-3 py-2"
                       value="{{ $oldVehicleLabel }}"
                       required>

                <input type="hidden"
                       name="vehicle_id"
                       id="vehicle_id"
                       value="{{ old('vehicle_id') }}">

                <div id="vehicle_suggestions"
                     class="hidden absolute z-20 mt-1 w-full bg-white border rounded shadow-lg max-h-60 overflow-y-auto">
                </div>

                <p class="text-xs text-gray-400 mt-1">
                    Ketik untuk mencari kendaraan yang tersedia, lalu pilih dari saran yang muncul.
                </p>
            </div>

            {{-- Driver --}}
            <input type="hidden"
                   name="driver_id"
                   value="{{ $driver->id ?? '' }}">

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Driver
                </label>

                <input type="text"
                       value="{{ $driver->name ?? 'Tidak ada driver' }}"
                       disabled
                       class="w-full border rounded px-3 py-2 bg-gray-100">

                <p class="text-xs text-gray-400 mt-1">
                    Driver diambil dari user yang login
                </p>
            </div>

            {{-- Tanggal --}}
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Tanggal Pengisian <span class="text-red-500">*</span>
                </label>

                <input type="date"
                       name="filling_date"
                       value="{{ old('filling_date', date('Y-m-d')) }}"
                       class="w-full border rounded px-3 py-2"
                       required>
            </div>

            {{-- Odometer --}}
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Odometer Saat Ini (km) <span class="text-red-500">*</span>
                </label>

                <input type="number"
                       name="odometer_start"
                       value="{{ old('odometer_start') }}"
                       class="w-full border rounded px-3 py-2"
                       min="0"
                       required>
            </div>

            {{-- Fuel --}}
            <div class="grid grid-cols-2 gap-4">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700"
                           id="fuel_unit_label">
                        Liter <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="fuel_liters"
                           id="fuel_liters"
                           value="{{ old('fuel_liters') }}"
                           class="w-full border rounded px-3 py-2"
                           min="0.01"
                           step="0.01"
                           required>
                           <p class="text-xs text-gray-500 mt-1">Isi jumlah liter bahan bakar yang dibeli (contoh: 50.5).</p>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700">
                        Harga Total <span class="text-red-500">*</span>
                    </label>

                    <input type="number"
                           name="fuel_total_price"
                           value="{{ old('fuel_total_price') }}"
                           class="w-full border rounded px-3 py-2"
                           min="0"
                           step="0.01"
                           required>
                           <p class="text-xs text-gray-500 mt-1">Masukkan total harga dalam angka (contoh: 750000).</p>
                </div>

            </div>

            {{-- 3 FOTO (kamera hanya untuk mobile):
                 1) Foto km + indikator BBM/baterai SEBELUM pengisian  -> wajib untuk simpan draft
                 2) Foto km + indikator BBM/baterai SETELAH pengisian  -> wajib untuk kirim final
                 3) Struk / bukti pengisian                           -> wajib untuk kirim final --}}
            @php
                $photoFields = [
                    [
                        'key'   => 'photo_dashboard_before',
                        'label' => 'Foto Km dan Indikator BBM/Baterai Sebelum Pengisian',
                        'hint'  => 'Foto km (odometer) dan indikator BBM/baterai sebelum pengisian, langsung dari kamera.',
                        'empty' => 'Foto Km dan Indikator BBM/Baterai Sebelum Pengisian',
                        'phase' => 'before',
                    ],
                    [
                        'key'   => 'photo_dashboard_after',
                        'label' => 'Foto Km dan Indikator BBM/Baterai Setelah Pengisian',
                        'hint'  => 'Foto km (odometer) dan indikator BBM/baterai setelah pengisian, langsung dari kamera.',
                        'empty' => 'Foto Km dan Indikator BBM/Baterai Setelah Pengisian',
                        'phase' => 'after',
                    ],
                    [
                        'key'   => 'receipt_file',
                        'label' => 'Foto Struk Pengisian',
                        'hint'  => 'Tekan ikon kamera untuk mengambil foto struk pengisian.',
                        'empty' => 'Foto Struk Pengisian',
                        'phase' => 'after',
                    ],
                ];
            @endphp

            {{-- Catatan alur untuk yang mengisi --}}
            <div id="bbm_note_box" class="hidden mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">
                <p class="font-semibold mb-1">⛽ Kendaraan BBM</p>
                <p>Tidak ada draft. Isi semua data, foto km dan indikator BBM sebelum dan sesudah pengisian, serta struk, lalu tekan <strong>Simpan &amp; Kirim</strong>.</p>
            </div>

            <div id="ev_note_box" class="hidden mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                <p class="font-semibold mb-1">🔌 Alur pengisian kendaraan listrik</p>
                <p><strong>1. Sebelum mengisi:</strong> isi kendaraan, odometer, lalu foto km dan indikator BBM/baterai → tekan <strong>Simpan Draft</strong>.</p>
                <p><strong>2. Setelah mengisi:</strong> buka draft di daftar log → tekan <strong>Lengkapi</strong> (liter, harga, foto km dan indikator setelah pengisian, struk).</p>
                <p class="mt-2 rounded bg-white/60 px-2 py-1 text-xs font-semibold text-red-700">🔒 Catatan: draft hanya bisa dilengkapi selama {{ \App\Models\Drms\FuelLog::DRAFT_TTL_HOURS }} jam sejak dibuat. Lewat dari itu draft terkunci dan tidak bisa diubah atau dilengkapi lagi, jadi lengkapi sebelum batas waktu.</p>
                <p class="text-xs mt-2 text-amber-700">Kalau semua sudah siap sekarang, isi semuanya lalu tekan <strong>Simpan &amp; Kirim</strong>. Pastikan odometer dan indikator BBM/baterai terlihat jelas dan tidak buram.</p>
            </div>

            @foreach($photoFields as $pf)
            <div class="mb-4 photo-field" data-key="{{ $pf['key'] }}" data-empty="{{ $pf['empty'] }}">

                <label class="block text-sm font-medium text-gray-700 mb-2">
                    {{ $pf['label'] }}
                    @if($pf['phase'] === 'before')
                        <span class="text-red-500">*</span>
                    @else
                        <span class="text-xs font-normal text-gray-400">(wajib saat Simpan &amp; Kirim)</span>
                    @endif
                </label>

                <div class="flex items-center gap-3">

                    {{-- Tombol Kamera (mobile) --}}
                    <label for="{{ $pf['key'] }}"
                           class="w-14 h-14 flex items-center justify-center
                                  bg-blue-600 text-white rounded-full
                                  cursor-pointer hover:bg-blue-700
                                  active:bg-blue-800
                                  transition shadow">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             class="w-7 h-7"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0118.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>

                    </label>

                    {{-- Input file dengan capture.
                         Foto dashboard: SELALU kamera langsung (capture="environment").
                         Foto struk: untuk kendaraan listrik atribut capture dilepas lewat JS
                         (boleh pilih dari galeri hp), selain itu tetap kamera langsung. --}}
                    <input type="file"
                           id="{{ $pf['key'] }}"
                           name="{{ $pf['key'] }}"
                           accept="image/*"
                           capture="environment"
                           class="hidden">

                    {{-- Status File --}}
                    <span id="{{ $pf['key'] }}_name"
                          class="text-sm text-gray-500">
                        {{ $pf['empty'] }}
                    </span>

                </div>

                {{-- Preview --}}
                <div id="{{ $pf['key'] }}_preview"
                     class="hidden mt-3">

                    <div class="relative inline-block">

                        <img id="{{ $pf['key'] }}_preview_img"
                             src=""
                             alt="Preview {{ $pf['empty'] }}"
                             class="w-40 h-40 object-cover rounded-lg border shadow">

                        <button type="button"
                                id="{{ $pf['key'] }}_remove"
                                class="absolute -top-2 -right-2
                                       w-7 h-7
                                       bg-red-600 text-white
                                       rounded-full
                                       flex items-center justify-center
                                       hover:bg-red-700
                                       shadow">
                            ×
                        </button>

                    </div>

                </div>

                <p class="text-xs text-gray-400 mt-2">
                    {{ $pf['hint'] }}
                </p>

                <p id="{{ $pf['key'] }}_error" class="hidden text-xs text-red-600 font-medium mt-1">
                    {{ $pf['label'] }} wajib diisi.
                </p>

            </div>
            @endforeach

            {{-- Catatan --}}
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">
                    Catatan
                </label>

                <textarea name="notes"
                          rows="2"
                          class="w-full border rounded px-3 py-2">{{ old('notes') }}</textarea>
            </div>

            {{-- Button: save_mode dikirim lewat input hidden (diisi saat tombol diklik) --}}
            <input type="hidden" name="save_mode" id="save_mode" value="submit">
            <div class="flex flex-wrap justify-end gap-2">

                <a href="{{ route('drms.fuel-logs.index') }}"
                   class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">
                    Batal
                </a>

                {{-- formnovalidate: draft hanya butuh kendaraan, odometer, foto sebelum (dicek manual di JS) --}}
                <button type="submit"
                        id="btn_draft"
                        formnovalidate
                        class="hidden px-4 py-2 bg-amber-500 text-white rounded hover:bg-amber-600">
                    Simpan Draft
                </button>

                <button type="submit"
                        id="btn_submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    Simpan &amp; Kirim
                </button>

            </div>

        </form>
    </div>
</div>

{{-- Tampilan untuk desktop (kosong / pesan alternatif) --}}
<div class="hidden md:block">
    {{-- Kosongkan atau beri pesan --}}
    <div class="container mx-auto max-w-2xl py-8 text-center text-gray-500">
        <p>Halaman ini hanya tersedia di perangkat mobile.</p>
    </div>
</div>

{{-- ========================================================= --}}
{{-- JAVASCRIPT --}}
{{-- ========================================================= --}}
<script>
    const VEHICLES_DATA = [
        @foreach($vehicles as $v)
        {
            id: {{ $v->id }},
            plate: @json($v->plate_number),
            type: @json($v->type),
            fuel: @json($v->fuel_type ?: 'Bensin'),
            label: @json(
                $v->plate_number .
                ' - ' .
                $v->type .
                ' (' .
                ($v->fuel_type ?: 'Bensin') .
                ')'
            )
        },
        @endforeach
    ];

    // Daftar foto (harus sama dengan key di $photoFields).
    // Foto sebelum wajib di kedua mode; sesudah + struk hanya wajib saat Simpan & Kirim.
    const PHOTO_KEYS = ['photo_dashboard_before', 'photo_dashboard_after', 'receipt_file'];
    const PHOTO_REQUIRED_ALWAYS = ['photo_dashboard_before'];

    document.addEventListener('DOMContentLoaded', function () {

        /* =====================================================
         * VEHICLE
         * ===================================================== */
        const searchInput   = document.getElementById('vehicle_search');
        const hiddenInput   = document.getElementById('vehicle_id');
        const suggestionBox = document.getElementById('vehicle_suggestions');
        const fuelUnitLabel = document.getElementById('fuel_unit_label');

        function updateFuelUnit(fuelType) {
            let unit = 'Liter';
            if (fuelType && fuelType.toLowerCase() === 'listrik') {
                unit = 'kWh';
            }
            fuelUnitLabel.innerHTML = unit + ' <span class="text-red-500">*</span>';
        }

        // Draft hanya untuk kendaraan listrik: tombol Simpan Draft dan catatan alur EV hanya tampil untuk EV;
        // kendaraan BBM melihat catatan "tidak ada draft". Belum pilih kendaraan -> keduanya disembunyikan.
        function updateDraftMode(fuelType) {
            const chosen = !!fuelType;
            const isElectric = chosen && fuelType.toLowerCase() === 'listrik';
            document.getElementById('btn_draft').classList.toggle('hidden', !isElectric);
            document.getElementById('ev_note_box').classList.toggle('hidden', !isElectric);
            document.getElementById('bbm_note_box').classList.toggle('hidden', !chosen || isElectric);
        }

        // Mobil listrik: boleh ambil foto dari galeri hp (tanpa atribut capture).
        // Mobil lain: wajib ambil foto langsung dari kamera (capture="environment").
        //
        // Catatan iOS Safari: mengubah atribut `capture` pada <input type="file"> yang sudah
        // ada TIDAK dihormati (iPhone tetap langsung buka kamera). Jadi elemen input-nya
        // dibuat ulang dengan atribut yang benar, bukan sekadar removeAttribute().
        const photoBinders = {};   // key -> fungsi untuk pasang listener 'change' ke input baru

        function updateReceiptCaptureMode(fuelType) {
            const oldInput = document.getElementById('receipt_file');
            if (!oldInput) return;

            const isElectric = !!fuelType && fuelType.toLowerCase() === 'listrik';
            const hasCapture = oldInput.hasAttribute('capture');
            if (isElectric !== hasCapture) return;   // mode sudah sesuai, tidak perlu apa-apa

            const newInput = document.createElement('input');
            newInput.type = 'file';
            newInput.id = oldInput.id;
            newInput.name = oldInput.name;
            newInput.accept = 'image/*';
            newInput.className = oldInput.className;
            if (!isElectric) newInput.setAttribute('capture', 'environment');

            // Pertahankan foto yang sudah dipilih (kalau ada) saat kendaraan diganti.
            try {
                if (oldInput.files && oldInput.files.length > 0) {
                    newInput.files = oldInput.files;
                }
            } catch (err) { /* abaikan */ }

            oldInput.replaceWith(newInput);
            if (photoBinders.receipt_file) photoBinders.receipt_file(newInput);
        }

        function hideSuggestions() {
            suggestionBox.innerHTML = '';
            suggestionBox.classList.add('hidden');
        }

        function renderSuggestions(list) {
            if (!list.length) {
                suggestionBox.innerHTML =
                    '<div class="px-3 py-2 text-sm text-gray-500">' +
                    'Kendaraan tidak ditemukan / tidak tersedia' +
                    '</div>';
                suggestionBox.classList.remove('hidden');
                return;
            }

            suggestionBox.innerHTML = list.map(v => `
                <div
                    class="vehicle-option px-3 py-2 text-sm
                           hover:bg-blue-50 cursor-pointer
                           border-b last:border-b-0"
                    data-id="${v.id}"
                    data-fuel="${v.fuel}"
                    data-label="${v.label.replace(/"/g, '&quot;')}">
                    ${v.label}
                </div>
            `).join('');

            suggestionBox.classList.remove('hidden');

            suggestionBox
                .querySelectorAll('.vehicle-option')
                .forEach(function (el) {
                    el.addEventListener('click', function () {
                        hiddenInput.value = this.getAttribute('data-id');
                        searchInput.value = this.getAttribute('data-label');
                        updateFuelUnit(this.getAttribute('data-fuel'));
                        updateReceiptCaptureMode(this.getAttribute('data-fuel'));
                        updateDraftMode(this.getAttribute('data-fuel'));
                        hideSuggestions();
                    });
                });
        }

        function search(term) {
            const q = term.trim().toLowerCase();
            if (!q) return [];
            return VEHICLES_DATA
                .filter(v =>
                    v.plate.toLowerCase().includes(q) ||
                    v.type.toLowerCase().includes(q)
                )
                .slice(0, 15);
        }

        searchInput.addEventListener('input', function () {
            hiddenInput.value = '';
            updateDraftMode(null);   // kendaraan belum dipilih lagi -> sembunyikan tombol draft
            const results = search(this.value);
            if (this.value.trim().length === 0) {
                hideSuggestions();
                return;
            }
            renderSuggestions(results);
        });

        searchInput.addEventListener('focus', function () {
            if (this.value.trim().length > 0 && !hiddenInput.value) {
                renderSuggestions(search(this.value));
            }
        });

        document.addEventListener('click', function (e) {
            if (!searchInput.contains(e.target) && !suggestionBox.contains(e.target)) {
                hideSuggestions();
            }
        });

        // Mode simpan ditentukan tombol yang diklik (draft / submit)
        let isSubmitting = false;
        const saveModeInput = document.getElementById('save_mode');
        document.getElementById('btn_draft').addEventListener('click', function () { saveModeInput.value = 'draft'; });
        document.getElementById('btn_submit').addEventListener('click', function () { saveModeInput.value = 'submit'; });

        searchInput
            .closest('form')
            .addEventListener('submit', function (e) {
                // Sudah terkirim -> blok klik/tap berikutnya.
                if (isSubmitting) { e.preventDefault(); return; }
                let hasError = false;
                const isDraft = saveModeInput.value === 'draft';

                // Draft dikirim dengan formnovalidate, jadi odometer dicek manual di sini.
                if (isDraft) {
                    const odo = document.querySelector('input[name="odometer_start"]');
                    if (!odo.value) {
                        e.preventDefault();
                        odo.setCustomValidity('Odometer wajib diisi untuk menyimpan draft.');
                        odo.reportValidity();
                        odo.addEventListener('input', function () { odo.setCustomValidity(''); }, { once: true });
                        return;
                    }
                }

                if (!hiddenInput.value) {
                    e.preventDefault();
                    searchInput.setCustomValidity('Silakan pilih kendaraan dari daftar saran.');
                    searchInput.reportValidity();
                    hasError = true;
                } else {
                    searchInput.setCustomValidity('');
                }

                // Foto wajib divalidasi manual di sini karena atribut `required` pada
                // <input type="file"> yang disembunyikan (display:none) tidak bisa difokuskan
                // browser dan bisa membuat submit gagal tanpa pesan.
                // Draft: hanya foto sebelum. Kirim: semua foto.
                let firstMissing = null;
                PHOTO_KEYS.forEach(function (key) {
                    const input = document.getElementById(key);
                    const err = document.getElementById(key + '_error');
                    const mustHave = !isDraft || PHOTO_REQUIRED_ALWAYS.includes(key);
                    if (mustHave && (!input.files || input.files.length === 0)) {
                        err.classList.remove('hidden');
                        if (!firstMissing) firstMissing = err;
                    } else {
                        err.classList.add('hidden');
                    }
                });
                if (firstMissing) {
                    e.preventDefault();
                    if (!hasError) {
                        firstMissing.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    hasError = true;
                }
            });

        // Kunci tombol begitu form benar-benar terkirim (validasi lolos). Listener ini terdaftar
        // setelah listener validasi, jadi e.defaultPrevented sudah final di sini.
        searchInput.closest('form').addEventListener('submit', function (e) {
            if (e.defaultPrevented || isSubmitting) return;
            isSubmitting = true;
            // setTimeout: biarkan browser menyusun data form dulu sebelum tombol di-disable.
            setTimeout(function () {
                ['btn_draft', 'btn_submit'].forEach(function (id) {
                    const b = document.getElementById(id);
                    b.disabled = true;
                    b.classList.add('opacity-60', 'cursor-not-allowed');
                    if (id === 'btn_' + saveModeInput.value) b.textContent = 'Menyimpan... (jangan tutup halaman)';
                });
            }, 0);
        });

        // Tombol Back dari bfcache: form jangan tetap terkunci.
        window.addEventListener('pageshow', function (ev) { if (ev.persisted) window.location.reload(); });

        searchInput.addEventListener('input', function () {
            this.setCustomValidity('');
        });

        if (hiddenInput.value) {
            const selected = VEHICLES_DATA.find(v => String(v.id) === String(hiddenInput.value));
            updateFuelUnit(selected ? selected.fuel : null);
            updateReceiptCaptureMode(selected ? selected.fuel : null);
            updateDraftMode(selected ? selected.fuel : null);
        } else {
            updateFuelUnit(null);
            updateReceiptCaptureMode(null);
            updateDraftMode(null);
        }

        /* =====================================================
         * KAMERA (3 foto: dashboard sebelum, dashboard sesudah, struk)
         * ===================================================== */
        const MAX_SIZE = 5 * 1024 * 1024; // samakan dengan max:5120 di server

        // Kompres foto di browser sebelum diupload, supaya tidak kena limit
        // "max:5120" (5MB) di server sebelum sempat dikompres ulang di backend.
        // Foto langsung dari kamera HP modern seringkali > 5MB.
        function compressImage(file, maxDim, quality) {
            return new Promise(function (resolve, reject) {
                const img = new Image();
                const reader = new FileReader();

                reader.onload = function (e) {
                    img.onload = function () {
                        let width = img.width;
                        let height = img.height;

                        if (width > height && width > maxDim) {
                            height = Math.round(height * (maxDim / width));
                            width = maxDim;
                        } else if (height > maxDim) {
                            width = Math.round(width * (maxDim / height));
                            height = maxDim;
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        canvas.getContext('2d').drawImage(img, 0, 0, width, height);

                        canvas.toBlob(function (blob) {
                            if (!blob) {
                                reject(new Error('Gagal kompres gambar'));
                                return;
                            }
                            const newName = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                            resolve(new File([blob], newName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            }));
                        }, 'image/jpeg', quality);
                    };
                    img.onerror = reject;
                    img.src = e.target.result;
                };
                reader.onerror = reject;
                reader.readAsDataURL(file);
            });
        }

        function setupPhotoField(key) {
            const wrap        = document.querySelector('.photo-field[data-key="' + key + '"]');
            const emptyText   = wrap.getAttribute('data-empty');
            let   fileInput   = document.getElementById(key);
            const fileName    = document.getElementById(key + '_name');
            const preview     = document.getElementById(key + '_preview');
            const previewImg  = document.getElementById(key + '_preview_img');
            const removeBtn   = document.getElementById(key + '_remove');
            const errorEl     = document.getElementById(key + '_error');

            async function onFileChange() {
                if (fileInput.files && fileInput.files.length > 0) {
                    let file = fileInput.files[0];

                    if (file.type.startsWith('image/') && file.size > MAX_SIZE) {
                        fileName.textContent = 'Mengompres foto...';
                        try {
                            const compressed = await compressImage(file, 1600, 0.7);
                            if (compressed.size < file.size) {
                                file = compressed;
                                const dt = new DataTransfer();
                                dt.items.add(file);
                                fileInput.files = dt.files;
                            }
                        } catch (err) {
                            console.error('Gagal kompres foto:', err);
                        }
                    }

                    fileName.textContent = file.name;
                    fileName.classList.remove('text-gray-500');
                    fileName.classList.add('text-green-600');
                    errorEl.classList.add('hidden');

                    // OCR: baca foto yang baru dipilih (lihat script OCR di bawah)
                    if (window.ocr_on_photo) { window.ocr_on_photo(key, file); }

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        preview.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                }
            }

            function bindInput(input) {
                input.addEventListener('change', onFileChange);
            }
            photoBinders[key] = function (input) {
                fileInput = input;
                bindInput(input);
            };
            bindInput(fileInput);

            removeBtn.addEventListener('click', function () {
                fileInput = document.getElementById(key);
                fileInput.value = '';
                previewImg.src = '';
                preview.classList.add('hidden');
                fileName.textContent = emptyText;
                fileName.classList.remove('text-green-600');
                fileName.classList.add('text-gray-500');
            });
        }

        PHOTO_KEYS.forEach(setupPhotoField);

    });
</script>

{{-- ===================================================================================
     OCR: baca foto -> isi kolom sebagai SARAN. Driver tetap memeriksa dan boleh mengubah.
     Dipanggil dari onFileChange (window.ocr_on_photo). Tidak mengubah alur simpan.
     =================================================================================== --}}
<script>
(function () {
    var OCR_URL_STORE = @json(route('drms.ocr_jobs.store'));
    var OCR_URL_SHOW  = @json(route('drms.ocr_jobs.show', ['id' => '__ID__']));
    var OCR_POLL_MS   = 3000;
    var OCR_MAX_POLL  = 20;      // 20 x 3 detik = 60 detik, lewat itu isi manual

    function el(sel) { return document.querySelector(sel); }
    function csrf() { var t = el('input[name="_token"]'); return t ? t.value : ''; }
    function vehicleId() { var h = document.getElementById('vehicle_id'); return h ? h.value : ''; }
    function fillingDate() { var d = el('input[name="filling_date"]'); return d ? d.value : ''; }
    function isElectric() {
        var id = vehicleId();
        if (!id || typeof VEHICLES_DATA === 'undefined') return false;
        var v = VEHICLES_DATA.find(function (x) { return String(x.id) === String(id); });
        return !!v && String(v.fuel || '').toLowerCase() === 'listrik';
    }
    function fmt(n) { return Number(n).toLocaleString('id-ID'); }

    // Teks bantu di bawah elemen anchor
    function hint(anchor, text, tone) {
        if (!anchor) return;
        var key = 'ocr-hint-' + (anchor.id || anchor.name || 'x');
        var p = document.querySelector('[data-ocr-hint="' + key + '"]');
        if (!p) {
            p = document.createElement('p');
            p.setAttribute('data-ocr-hint', key);
            p.className = 'text-xs mt-1 font-medium';
            anchor.insertAdjacentElement('afterend', p);
        }
        p.className = 'text-xs mt-1 font-medium ' + (tone === 'warn' ? 'text-amber-700' : (tone === 'bad' ? 'text-red-600' : 'text-blue-700'));
        p.textContent = text;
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

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    // Kirim foto -> tunggu hasil (maks 60 detik). Mengembalikan {status, result, id}
    async function run(file, kind) {
        try {
            var blob = await shrink(file);
            var fd = new FormData();
            fd.append('image', blob, 'ocr.jpg');
            fd.append('kind', kind);
            if (vehicleId()) fd.append('vehicle_id', vehicleId());
            if (fillingDate()) fd.append('filling_date', fillingDate());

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

    // Simpan id job di form (untuk pembelajaran per kendaraan nanti). Field tambahan diabaikan server.
    function rememberJob(name, id) {
        if (!id) return;
        var form = el('input[name="form_token"]').closest('form');
        var inp = form.querySelector('input[name="' + name + '"]');
        if (!inp) {
            inp = document.createElement('input');
            inp.type = 'hidden'; inp.name = name;
            form.appendChild(inp);
        }
        inp.value = id;
    }

    function failedText(s) {
        return s.status === 'timeout'
            ? 'Foto belum terbaca otomatis (terlalu lama). Isi manual.'
            : 'Foto tidak terbaca otomatis. Isi manual.';
    }

    function mark(input) { input.classList.add('border-amber-400'); input.addEventListener('input', function () { input.classList.remove('border-amber-400'); }, { once: true }); }

    async function onOdometerBefore(file) {
        var input = el('input[name="odometer_start"]');
        hint(input, 'Membaca foto…');
        var s = await run(file, 'odometer');
        rememberJob('ocr_job_odometer_before', s.id);
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) { hint(input, failedText(s), 'warn'); return; }

        var typed = input.value ? parseInt(input.value, 10) : null;
        if (typed === null) {
            input.value = res.value; mark(input);
            hint(input, 'Terbaca otomatis dari foto: ' + fmt(res.value) + ' km. Periksa, ubah jika salah.');
        } else if (typed !== res.value) {
            hint(input, 'Foto terbaca ' + fmt(res.value) + ' km, isian Anda ' + fmt(typed) + ' km. Periksa lagi.', 'warn');
        } else {
            hint(input, 'Sesuai dengan foto (' + fmt(res.value) + ' km).');
        }
        if (res.plausible === false && res.last_km) {
            hint(input, 'Angka ' + fmt(res.value) + ' km di luar perkiraan (km terakhir kendaraan: ' + fmt(res.last_km) + '). Periksa foto.', 'warn');
        }
    }

    async function onOdometerAfter(file) {
        var anchor = document.getElementById('photo_dashboard_after_error');
        hint(anchor, 'Membaca foto…');
        var s = await run(file, 'odometer');
        rememberJob('ocr_job_odometer_after', s.id);
        var res = s.result || {};
        if (s.status !== 'done' || !res.value) { hint(anchor, ''); return; }
        var start = parseInt((el('input[name="odometer_start"]') || {}).value || '', 10);
        if (!isNaN(start) && res.value < start) {
            hint(anchor, 'Km sesudah terbaca ' + fmt(res.value) + ', lebih kecil dari km sebelum (' + fmt(start) + '). Periksa foto.', 'bad');
        } else {
            hint(anchor, 'Km sesudah terbaca ' + fmt(res.value) + ' km.');
        }
    }

    async function onReceipt(file) {
        var qtyInput = document.getElementById('fuel_liters');
        var priceInput = el('input[name="fuel_total_price"]');
        hint(priceInput, 'Membaca struk…');
        var s = await run(file, 'receipt');
        rememberJob('ocr_job_receipt', s.id);
        var res = s.result || {};
        if (s.status !== 'done') { hint(priceInput, failedText(s), 'warn'); return; }

        var qty = isElectric() ? res.kwh : res.liters;
        var unit = isElectric() ? 'kWh' : 'liter';
        var notes = [];

        if (qty) {
            if (!qtyInput.value) { qtyInput.value = qty; mark(qtyInput); hint(qtyInput, 'Terbaca otomatis dari struk: ' + qty + ' ' + unit + '. Periksa.'); }
            else if (Number(qtyInput.value) !== Number(qty)) { hint(qtyInput, 'Struk terbaca ' + qty + ' ' + unit + ', isian Anda ' + qtyInput.value + '. Periksa lagi.', 'warn'); }
        } else { notes.push(unit); }

        if (res.total) {
            if (!priceInput.value) { priceInput.value = res.total; mark(priceInput); hint(priceInput, 'Terbaca otomatis dari struk: Rp ' + fmt(res.total) + '. Periksa.'); }
            else if (Number(priceInput.value) !== Number(res.total)) { hint(priceInput, 'Struk terbaca Rp ' + fmt(res.total) + ', isian Anda Rp ' + fmt(priceInput.value) + '. Periksa lagi.', 'warn'); }
        } else { notes.push('total harga'); }

        if (notes.length) { hint(priceInput, 'Tidak terbaca otomatis: ' + notes.join(', ') + '. Isi manual.', 'warn'); }
    }

    // Titik masuk dari onFileChange (satu kali per foto yang dipilih)
    window.ocr_on_photo = function (key, file) {
        if (!file || !file.type || file.type.indexOf('image/') !== 0) return;
        if (key === 'photo_dashboard_before') onOdometerBefore(file);
        else if (key === 'photo_dashboard_after') onOdometerAfter(file);
        else if (key === 'receipt_file') onReceipt(file);
    };
})();
</script>

@endsection
__OCR_FILE_7__


# ---------------------------------------------------------------- 5. patch routes + .env
say "Mem-patch routes..."
php "$BK/patch_routes.php" || { rollback_now; die "patch routes gagal (tidak ada perubahan yang tersisa)."; }

if [ -f .env ]; then
  if grep -q '^OCR_ORIGIN=' .env; then
    say "  .env sudah punya OCR_ORIGIN: $(grep '^OCR_ORIGIN=' .env) (tidak diubah)"
  else
    [ -z "$(tail -c1 .env)" ] || echo >> .env
    printf '# OCR (patch)\nOCR_ORIGIN=%s\n' "$ORIGIN" >> .env
    say "  .env: OCR_ORIGIN=$ORIGIN"
  fi
else
  say "  PERINGATAN: .env tidak ada. Tambahkan manual: OCR_ORIGIN=$ORIGIN"
fi

# ---------------------------------------------------------------- 6. cek sintaks
BAD=0
for f in "${NEWFILES[@]}" routes/web.php routes/api.php; do
  case "$f" in *.php) php -l "$f" >/dev/null 2>&1 || { say "  SINTAKS ERROR: $f"; BAD=1; } ;; esac
done
[ "$BAD" -eq 0 ] || { rollback_now; die "ada file dengan sintaks error. Semua dibatalkan."; }
say "Sintaks PHP: OK"

# ---------------------------------------------------------------- 7. artisan
if [ "$NO_ARTISAN" -eq 1 ]; then
  say "Lewati artisan (--no-artisan). Jalankan sendiri:"
  say "  php artisan migrate --path=$MIGRATION"
  say "  php artisan optimize:clear"
else
  touch "$BK/artisan_used"
  say ""
  say "Migrasi lain yang BELUM jalan (tidak akan ikut dijalankan):"
  php artisan migrate:status 2>/dev/null | grep -i pending | grep -v create_ocr_jobs_table || say "  (tidak ada)"
  ANS="y"
  if [ "$ASSUME_YES" -ne 1 ]; then
    say ""
    say "Database dipakai bersama local & cloud. Tabel baru 'ocr_jobs' akan dibuat; tabel lain tidak disentuh."
    read -r -p "Sudah backup database dan lanjut migrasi OCR? [y/N] " ANS
  fi
  if [ "$ANS" = "y" ] || [ "$ANS" = "Y" ]; then
    php artisan migrate --path="$MIGRATION" --force || { rollback_now; die "migrasi gagal. File dibatalkan."; }
    touch "$BK/migrated"
  else
    say "Migrasi DILEWATI. Jalankan nanti: php artisan migrate --path=$MIGRATION"
  fi
  php artisan optimize:clear >/dev/null 2>&1 || { rollback_now; die "artisan gagal memuat aplikasi (kemungkinan route/kode error). Semua dibatalkan."; }
  CNT="$(php artisan route:list --path=ocr --json 2>/dev/null | php -r 'echo count((array) json_decode(stream_get_contents(STDIN), true));' 2>/dev/null || echo 0)"
  if [ "$CNT" = "8" ]; then say "Route OCR terdaftar: 8 dari 8"; else say "PERINGATAN: route OCR terdeteksi $CNT (diharapkan 8). Cek: php artisan route:list --path=ocr"; fi
fi

say ""
say "================ SELESAI ================"
say "Halaman baru : /drms/ocr_fuel_logs/create   (dari HP, atau Chrome DevTools mode HP)"
say "OCR_ORIGIN   : $ORIGIN"
say "Token worker : pakai GAFILES_AGENT_TOKEN yang sudah ada"
say "BATALKAN     : bash $BK/ocr_rollback.sh"
