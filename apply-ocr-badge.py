#!/usr/bin/env python3
"""
Simpan ASAL angka (OCR / OCR diubah / Manual) pada Log Perjalanan & Log BBM,
lalu tampilkan sebagai lencana di halaman verifikasi admin & detail BBM.

Yang dibuat/diubah:
  BARU  database/migrations/2026_12_16_000001_add_ocr_meta_to_drms_logs.php
  BARU  app/Models/Drms/Concerns/HasOcrMeta.php
  BARU  app/Support/OcrMeta.php
  BARU  resources/views/drms/partials/ocr-badge.blade.php
  UBAH  app/Models/Drms/FuelLog.php, TripLog.php          (+1 baris: use HasOcrMeta)
  UBAH  app/Http/Controllers/Drms/Ocr_TripLogController.php, Ocr_FuelLogController.php (store)
  UBAH  resources/views/drms/admin/verify_log.blade.php, drms/fuel_logs/show.blade.php (+lencana)
Controller LAMA (DriverTripLogController, FuelLogController) TIDAK diubah.

Jalankan dari ROOT repo:
    python3 apply-ocr-badge.py --dry-run
    python3 apply-ocr-badge.py
    php artisan migrate
    php artisan view:clear
Aman dijalankan berulang kali. Log lama (sebelum fitur ini) tidak diberi lencana.
"""
import os, re, sys

DRY = '--dry-run' in sys.argv
if not os.path.isdir('app/Http/Controllers/Drms') or not os.path.isdir('database/migrations'):
    sys.exit('Jalankan dari root repo Laravel. Sekarang: ' + os.getcwd())

changed, notes = [], []

def read(p):
    with open(p, encoding='utf-8') as f:
        return f.read()

def write(p, s, why):
    changed.append((p, why))
    if not DRY:
        os.makedirs(os.path.dirname(p), exist_ok=True)
        with open(p, 'w', encoding='utf-8') as f:
            f.write(s)

def new_file(p, content, why):
    if os.path.exists(p):
        return
    write(p, content, why)

# ---------------------------------------------------------------- file baru
MIGRATION = r'''<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['drms_fuel_logs', 'drms_trip_logs'];

    public function up(): void
    {
        foreach ($this->tables as $t) {
            if (Schema::hasTable($t) && ! Schema::hasColumn($t, 'ocr_meta')) {
                Schema::table($t, function (Blueprint $b) {
                    $b->json('ocr_meta')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'ocr_meta')) {
                Schema::table($t, function (Blueprint $b) {
                    $b->dropColumn('ocr_meta');
                });
            }
        }
    }
};
'''

TRAIT = r'''<?php

namespace App\Models\Drms\Concerns;

use Closure;
use Illuminate\Support\Facades\Schema;

/**
 * Menyimpan asal angka pada log yang disimpan lewat halaman OCR.
 *
 * ocr_meta = {"page":"ocr","fields":{"odometer_start":{"job":12,"read":45210}}}
 *   - ocr_meta kosong (null)  -> log lama / disimpan lewat halaman lama -> tanpa lencana
 *   - ada fields[kolom]       -> OCR berhasil membaca; dibandingkan dengan nilai akhir
 *   - tidak ada fields[kolom] -> diisi manual
 */
trait HasOcrMeta
{
    /** Diisi sementara oleh controller OCR selama store() berjalan (per kelas model). */
    protected static ?array $pendingOcrMeta = null;

    private static array $ocrMetaColumnCache = [];

    public static function bootHasOcrMeta(): void
    {
        static::saving(function ($model) {
            if (static::$pendingOcrMeta === null || ! static::hasOcrMetaColumn($model)) {
                return;
            }
            $now = is_array($model->ocr_meta) ? $model->ocr_meta : [];
            $model->ocr_meta = array_replace_recursive($now, static::$pendingOcrMeta);
        });
    }

    public function initializeHasOcrMeta(): void
    {
        $this->mergeCasts(['ocr_meta' => 'array']);
    }

    protected static function hasOcrMetaColumn($model): bool
    {
        $t = $model->getTable();
        if (! array_key_exists($t, self::$ocrMetaColumnCache)) {
            self::$ocrMetaColumnCache[$t] = Schema::hasColumn($t, 'ocr_meta');
        }

        return self::$ocrMetaColumnCache[$t];
    }

    /** Jalankan $fn; setiap save model ini di dalamnya ikut membawa $meta. */
    public static function withOcrMeta(array $meta, Closure $fn)
    {
        static::$pendingOcrMeta = $meta;
        try {
            return $fn();
        } finally {
            static::$pendingOcrMeta = null;
        }
    }

    /**
     * Status asal angka untuk satu kolom.
     * @return array|null  null = jangan tampilkan lencana.
     *   ['status' => 'ocr'|'changed'|'manual', 'read' => nilai OCR atau null]
     */
    public function ocrOrigin(string $field): ?array
    {
        $meta = $this->ocr_meta ?? null;
        if (! is_array($meta) || empty($meta['page'])) {
            return null;
        }
        $current = $this->getAttribute($field);
        if ($current === null || $current === '') {
            return null;
        }
        $read = $meta['fields'][$field]['read'] ?? null;
        if ($read === null) {
            return ['status' => 'manual', 'read' => null];
        }
        $same = abs((float) $current - (float) $read) < 0.01;

        return ['status' => $same ? 'ocr' : 'changed', 'read' => $read];
    }
}
'''

OCRMETA = r'''<?php

namespace App\Support;

use App\Models\Ocr_Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Menyusun ocr_meta dari id job OCR yang dikirim form (field tersembunyi ocr_job_*). */
class OcrMeta
{
    /**
     * @param array $map  ['ocr_job_xxx' => ['kind' => 'odometer', 'fields' => ['kolom' => ['kunci hasil', ...]]]]
     */
    public static function fromRequest(Request $request, array $map): array
    {
        $fields = [];

        foreach ($map as $input => $def) {
            $id = (int) $request->input($input);
            if ($id <= 0) {
                continue;
            }
            $job = Ocr_Job::where('id', $id)
                ->where('user_id', Auth::id())   // hanya job milik user ini
                ->where('kind', $def['kind'])
                ->where('status', 'done')
                ->first();
            if (! $job || ! is_array($job->result)) {
                continue;
            }
            foreach ($def['fields'] as $column => $keys) {
                foreach ((array) $keys as $key) {
                    $v = $job->result[$key] ?? null;
                    if (is_numeric($v) && (float) $v > 0) {
                        $fields[$column] = ['job' => $job->id, 'read' => $v + 0];
                        break;
                    }
                }
            }
        }

        return ['page' => 'ocr', 'fields' => $fields];
    }
}
'''

BADGE = r'''{{-- Lencana asal angka. Pakai: @include('drms.partials.ocr-badge', ['log' => $log, 'field' => 'odometer_start']) --}}
@php($__o = method_exists($log, 'ocrOrigin') ? $log->ocrOrigin($field) : null)
@if($__o)
    @if($__o['status'] === 'ocr')
        <span class="inline-flex items-center gap-1 ml-2 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-700 align-middle"
              title="Angka sama dengan hasil baca foto (OCR)">
            <i class="fas fa-camera"></i> OCR
        </span>
    @elseif($__o['status'] === 'changed')
        <span class="inline-flex items-center gap-1 ml-2 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 align-middle"
              title="Driver mengubah hasil baca foto. Periksa foto.">
            <i class="fas fa-pen"></i> OCR diubah (baca: {{ number_format($__o['read'], $__o['read'] == floor($__o['read']) ? 0 : 2, ',', '.') }})
        </span>
    @else
        <span class="inline-flex items-center gap-1 ml-2 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-600 align-middle"
              title="Diisi manual oleh driver (OCR tidak membaca / tidak dipakai)">
            <i class="fas fa-keyboard"></i> Manual
        </span>
    @endif
@endif
'''

new_file('database/migrations/2026_12_16_000001_add_ocr_meta_to_drms_logs.php', MIGRATION, 'migrasi kolom ocr_meta')
new_file('app/Models/Drms/Concerns/HasOcrMeta.php', TRAIT, 'trait HasOcrMeta')
new_file('app/Support/OcrMeta.php', OCRMETA, 'helper penyusun ocr_meta')
new_file('resources/views/drms/partials/ocr-badge.blade.php', BADGE, 'partial lencana')

# ---------------------------------------------------------------- model: use trait
TRAIT_USE = '    use \\App\\Models\\Drms\\Concerns\\HasOcrMeta;\n'
for p in ['app/Models/Drms/FuelLog.php', 'app/Models/Drms/TripLog.php']:
    if not os.path.exists(p):
        notes.append(p + ': tidak ditemukan'); continue
    s = read(p)
    if 'HasOcrMeta' in s:
        continue
    m = re.search(r'class\s+\w+\s+extends\s+Model\s*\{[ \t]*\n', s)
    if not m:
        notes.append(p + ': pola "class ... extends Model {" tidak ketemu -> tambahkan manual: use HasOcrMeta;')
        continue
    write(p, s[:m.end()] + TRAIT_USE + s[m.end():], 'use HasOcrMeta')

# ---------------------------------------------------------------- controller OCR (store)
trip_old = 'return $this->keepOnOcrPage(app(DriverTripLogController::class)->store($request, $requestId));'
trip_new = '''$meta = \\App\\Support\\OcrMeta::fromRequest($request, [
            'ocr_job_photo_before' => ['kind' => 'odometer', 'fields' => ['odometer_start' => ['value']]],
            'ocr_job_photo_after'  => ['kind' => 'odometer', 'fields' => ['odometer_finish' => ['value']]],
        ]);

        // ocr_meta ikut tersimpan pada save yang dilakukan store() lama (controller lama tidak diubah)
        return $this->keepOnOcrPage(\\App\\Models\\Drms\\TripLog::withOcrMeta($meta, function () use ($request, $requestId) {
            return app(DriverTripLogController::class)->store($request, $requestId);
        }));'''

fuel_old = 'return app(FuelLogController::class)->store($request);'
fuel_new = '''$meta = \\App\\Support\\OcrMeta::fromRequest($request, [
            'ocr_job_odometer_before' => ['kind' => 'odometer', 'fields' => ['odometer_start' => ['value']]],
            'ocr_job_receipt'         => ['kind' => 'receipt',  'fields' => [
                'fuel_liters' => ['liters', 'kwh'],
                'total_cost'  => ['total'],
            ]],
        ]);

        // ocr_meta ikut tersimpan pada save yang dilakukan store() lama (controller lama tidak diubah)
        return \\App\\Models\\Drms\\FuelLog::withOcrMeta($meta, function () use ($request) {
            return app(FuelLogController::class)->store($request);
        });'''

for p, old, new in [('app/Http/Controllers/Drms/Ocr_TripLogController.php', trip_old, trip_new),
                    ('app/Http/Controllers/Drms/Ocr_FuelLogController.php', fuel_old, fuel_new)]:
    if not os.path.exists(p):
        notes.append(p + ': tidak ditemukan'); continue
    s = read(p)
    if 'OcrMeta::fromRequest' in s:
        continue
    if old not in s:
        notes.append(p + ': baris store() bawaan tidak ketemu (sudah Anda ubah?) -> lewati, perlu dipasang manual')
        continue
    write(p, s.replace(old, new, 1), 'store() menyimpan ocr_meta')

# ---------------------------------------------------------------- view: lencana
def badge(field, var='$log'):
    return "@include('drms.partials.ocr-badge', ['log' => %s, 'field' => '%s'])" % (var, field)

# verifikasi admin (Log Perjalanan)
p = 'resources/views/drms/admin/verify_log.blade.php'
if os.path.exists(p):
    s = read(p)
    out, n = [], 0
    for line in s.split('\n'):
        out.append(line)
        for f in ('odometer_start', 'odometer_finish'):
            if ('$log->%s' % f) in line and 'number_format' in line and '</p>' in line \
               and 'ocr-badge' not in line:
                # sisipkan lencana di DALAM <p> (sebelum </p>)
                out[-1] = line.replace('</p>', ' ' + badge(f) + '</p>', 1); n += 1
    if n:
        write(p, '\n'.join(out), f'{n} lencana (odometer)')
else:
    notes.append(p + ': tidak ditemukan')

# detail BBM
p = 'resources/views/drms/fuel_logs/show.blade.php'
if os.path.exists(p):
    s = read(p)
    out, n = [], 0
    for line in s.split('\n'):
        st = line.strip()
        if st.startswith('<!--'):
            out.append(line); continue
        for f in ('odometer_start', 'fuel_liters', 'total_cost'):
            if ('$log->%s' % f) in line and '</dd>' in line and 'ocr-badge' not in line:
                i = line.rfind('</dd>')
                line = line[:i] + ' ' + badge(f) + line[i:]; n += 1
                break
        out.append(line)
    if n:
        write(p, '\n'.join(out), f'{n} lencana (BBM)')
else:
    notes.append(p + ': tidak ditemukan')

print(('[DRY-RUN] ' if DRY else '') + f'{len(changed)} perubahan:')
for p, why in changed:
    print(f'  - {p}  ({why})')
for n in notes:
    print('  *', n)
if not changed:
    print('Tidak ada yang perlu diubah (sudah diterapkan).')
