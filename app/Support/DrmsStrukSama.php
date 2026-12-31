<?php

namespace App\Support;

use App\Models\Drms\FuelLog;
use App\Models\Ocr_Job;

/**
 * Tanda struk sama di Log BBM (hanya baca, tidak menolak apa pun).
 * Hanya log yang sudah di-submit; draft tidak ditandai dan tidak dijadikan pembanding.
 *
 *  - sama    : nomor transaksi / ID sesi, atau jam + total + jumlah di struk sama (dari teks OCR).
 *  - mungkin : total dan jumlah sama pada tanggal yang sama, atau angkanya tidak bulat sehingga jarang
 *              berulang. Nominal bulat di hari lain (isi Rp300.000 rutin) wajar, jadi tidak ditandai.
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

    /** @return 'sama'|'mungkin'|null */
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

        $total = (float) $a->total_cost;
        $jumlah = (float) $a->fuel_liters;
        if ($total <= 0 || $jumlah <= 0 || $total !== (float) $b->total_cost || $jumlah !== (float) $b->fuel_liters) {
            return null;
        }
        $tidakBulat = fmod($total, 1000) != 0 && fmod($jumlah, 1) != 0;

        return $tidakBulat || $a->filling_date->isSameDay($b->filling_date) ? 'mungkin' : null;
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
