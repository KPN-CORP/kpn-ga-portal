<?php

namespace App\Support;

use App\Models\Drms\FuelLog;
use App\Models\Ocr_Job;

/**
 * Tanda struk sama di Log BBM (hanya baca, tidak menolak apa pun).
 * Hanya log yang sudah di-submit; draft tidak ditandai dan tidak dijadikan pembanding.
 *
 *  - sama    : nomor transaksi / ID sesi, atau jam + total + jumlah di struk sama (dari teks OCR).
 *  - isian   : tidak ada bukti dari OCR, tetapi kendaraan, tanggal, odometer, total, dan jumlah semuanya sama.
 *              Total dan jumlah saja tidak cukup: isi Rp300.000 rutin selalu menghasilkan angka yang sama.
 */
class DrmsStrukSama
{
    /**
     * Isi relasi 'strukSama' di tiap log: Collection log pembanding, masing-masing ['log', 'tingkat', 'struk'].
     *
     * @param  \Illuminate\Support\Collection<int, FuelLog>  $logs
     */
    public static function muat($logs): void
    {
        $logs->each(fn ($l) => $l->setRelation('strukSama', collect()));
        $final = $logs->where('is_draft', false)->values();
        if ($final->isEmpty()) {
            return;
        }

        $identitas = self::identitas($final->pluck('id')->all());

        // Pembanding: total sama, atau nomor struknya muncul di hasil OCR log lain
        $total = $final->pluck('total_cost')->filter(fn ($t) => $t > 0)->unique()->values()->all();
        $nomor = collect($identitas)->pluck('nomor')->filter()->unique();
        $idNomor = $nomor->isEmpty() ? [] : self::jobStruk()
            ->where(fn ($q) => $nomor->each(fn ($n) => $q->orWhere('result', 'like', "%$n%")))
            ->get(['id', 'context'])->map(fn ($j) => $j->context['isian']['id'] ?? null)->filter()->all();

        $lain = FuelLog::submitted()->with('vehicle', 'driver')
            ->where(fn ($q) => $q->whereIn('total_cost', $total)->orWhereIn('id', $idNomor))
            ->orderBy('id')->get();
        $identitas += self::identitas($lain->pluck('id')->diff(array_keys($identitas))->all());

        foreach ($final as $log) {
            $log->setRelation('strukSama', $lain->where('id', '!=', $log->id)
                ->map(fn ($b) => [
                    'log'     => $b,
                    'tingkat' => self::tingkat($log, $b, $identitas[$log->id] ?? null, $identitas[$b->id] ?? null),
                    'struk'   => [$identitas[$log->id] ?? null, $identitas[$b->id] ?? null], // [log ini, pembanding]
                ])
                ->filter(fn ($x) => $x['tingkat'] !== null)
                ->sortBy(fn ($x) => $x['tingkat'] === 'sama' ? 0 : 1)->values());
        }
    }

    /**
     * Id semua log yang perlu dicek admin: struk sama, isian sama persis, atau harga per liter/kWh tidak wajar.
     *
     * @return int[]
     */
    public static function idPerluDicek(): array
    {
        $semua = FuelLog::submitted()->with('vehicle:id,fuel_type')
            ->get(['id', 'vehicle_id', 'filling_date', 'odometer_start', 'fuel_liters', 'total_cost', 'is_draft']);
        $tidakWajar = $semua->filter(fn ($l) => $l->angkaTidakWajar() !== null)->pluck('id');

        // Calon dikumpulkan secara kasar, lalu diputuskan oleh muat() supaya aturannya tetap satu
        $identitas = collect(self::identitas($semua->pluck('id')->all()));
        $berulang = fn ($kunci) => $identitas->filter(fn ($i) => $i[$kunci])->map(fn ($i, $id) => ['id' => $id, 'k' => $i[$kunci]])
            ->groupBy('k')->filter(fn ($g) => $g->count() > 1)->flatten(1)->pluck('id');
        $isian = $semua->groupBy(fn ($l) => implode('|', [$l->vehicle_id, $l->filling_date->toDateString(), $l->odometer_start, $l->total_cost, $l->fuel_liters]))
            ->filter(fn ($g) => $g->count() > 1)->flatten(1)->pluck('id');
        $calon = $semua->whereIn('id', $berulang('nomor')->concat($berulang('waktu'))->concat($isian)->unique()->all())->values();
        self::muat($calon);

        return $calon->filter(fn ($l) => $l->strukSama->isNotEmpty())->pluck('id')->concat($tidakWajar)->unique()->values()->all();
    }

    /** @return 'sama'|'isian'|null */
    private static function tingkat(FuelLog $a, FuelLog $b, ?array $x, ?array $y): ?string
    {
        if ($x && $y) {
            $adaWaktu = $x['waktu'] && $y['waktu'];
            $waktuSama = $adaWaktu && $x['waktu'] === $y['waktu'];
            $angkaSama = $x['total'] && $x['total'] === $y['total'] && $x['jumlah'] === $y['jumlah'];
            $adaNomor = $x['nomor'] && $y['nomor'];

            // Nomor transaksi bisa berulang di SPBU lain, jadi jam atau total harus ikut sama
            if ($adaNomor && $x['nomor'] === $y['nomor'] && ($waktuSama || (! $adaWaktu && $angkaSama))) {
                return 'sama';
            }
            if ($waktuSama && $angkaSama) {
                return 'sama';
            }
            if ($adaWaktu || $adaNomor) {
                return null; // terbukti struk yang berbeda
            }
        }

        $isianSama = $a->total_cost > 0
            && (int) $a->vehicle_id === (int) $b->vehicle_id
            && $a->filling_date->isSameDay($b->filling_date)
            && (int) $a->odometer_start === (int) $b->odometer_start
            && (float) $a->total_cost === (float) $b->total_cost
            && (float) $a->fuel_liters === (float) $b->fuel_liters;

        return $isianSama ? 'isian' : null;
    }

    /**
     * Ciri struk dari teks OCR, per id log. Log tanpa hasil OCR (sebelum OCR dicatat) tidak ada di sini.
     *
     * @return array<int, array{nomor:?string, waktu:?string, total:?int, jumlah:?float}>
     */
    private static function identitas(array $idLog): array
    {
        if (! $idLog) {
            return [];
        }
        $tanda = implode(',', array_fill(0, count($idLog), '?'));
        $jobs = self::jobStruk()
            ->whereRaw("CAST(JSON_UNQUOTE(JSON_EXTRACT(context, '$.isian.id')) AS UNSIGNED) IN ($tanda)", array_values($idLog))
            ->orderBy('id')->get(['id', 'context', 'result']);
        $foto = FuelLog::whereIn('id', $idLog)->pluck('receipt_file', 'id');

        $hasil = [];
        foreach ($jobs as $j) {
            $isian = $j->context['isian'];
            if (($foto[$isian['id']] ?? null) !== ($isian['foto'] ?? null)) {
                continue; // foto struk sudah diganti
            }
            $r = $j->result ?? [];
            $teks = implode("\n", $r['raw'] ?? []);
            $nomor = preg_match('/No\.?\s*Trans\w*\s*[:.]?\s*(\d{5,})/i', $teks, $m)
                || preg_match('/\b(ID\d{2}[A-Z0-9]{5,})\b/', $teks, $m) ? $m[1] : null;
            $waktu = $r['date'] ?? null;
            $jumlah = $r['liters'] ?? $r['kwh'] ?? null;
            $hasil[(int) $isian['id']] = [
                'nomor'  => $nomor,
                'waktu'  => $waktu && str_contains($waktu, ':') ? $waktu : null,
                'total'  => isset($r['total']) ? (int) $r['total'] : null,
                'jumlah' => $jumlah === null ? null : round((float) $jumlah, 2),
            ];
        }

        return $hasil;
    }

    private static function jobStruk()
    {
        return Ocr_Job::where('kind', 'receipt')->where('status', 'done')
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(context, '$.isian.log')) = 'fuel'");
    }
}
