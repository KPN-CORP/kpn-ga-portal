<?php

namespace App\Services\Memos;

use App\Services\FinGrab\InvoiceParser;
use Carbon\Carbon;

/**
 * Membaca PDF dari Arandra Residence (PT. Cempaka Sinergy Realty): invoice IPL / listrik / air, dan faktur pajaknya.
 * Memakai aturan biasa karena format PDF-nya tetap; hasilnya diperiksa dengan hitungan di invoice itu sendiri.
 */
class ArandraInvoiceReader
{
    private const BULAN = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7,
        'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    /**
     * @return array{jenis:'invoice'|'faktur'|'lain', pesan?:string} dan isi dokumennya
     */
    public static function baca(string $path): array
    {
        try {
            $t = InvoiceParser::extractText($path);
        } catch (\Throwable $e) {
            report($e);

            return ['jenis' => 'lain', 'pesan' => 'PDF tidak bisa dibaca. Kemungkinan hasil scan, bukan PDF asli.'];
        }

        if (preg_match('/Faktur Pajak/i', $t) && preg_match('/Referensi:\s*(\w+)/', $t)) {
            return self::faktur($t);
        }
        if (preg_match('/Arandra Residence/i', $t) && preg_match('/No\. Invoice\s*:/', $t)) {
            return self::invoice($t);
        }

        return ['jenis' => 'lain', 'pesan' => 'Bukan invoice atau faktur pajak Arandra.'];
    }

    private static function invoice(string $t): array
    {
        $d = [
            'jenis'     => 'invoice',
            'no'        => self::ambil('/No\. Invoice\s*:\s*(\S+)/', $t),
            'unit'      => self::ambil('/^\s*Unit\s*:\s*(\S+)/m', $t),
            'pemilik'   => self::ambil('/Nama Pemilik\s*:\s*(.+?)(?:\s{3,}|$)/m', $t),
            'tanggal'   => self::tanggal(self::ambil('/Tanggal Invoice\s*:\s*(\d{1,2} \w+ \d{4})/', $t)),
            'tempo'     => self::tanggal(self::ambil('/Jatuh Tempo\s*:\s*(\d{1,2} \w+ \d{4})/', $t)),
            'ipl'       => self::rp('/^\s*Periode\s*:[^\n]*?Rp\.\s+([\d,]+\.\d\d)\s*$/m', $t),
            'sinking'   => self::rp('/^\s*2\s+Sinking Fund[^\n]*Rp\.\s+([\d,]+\.\d\d)\s*$/m', $t),
            'materai'   => self::rp('/^\s*Materai\s+Rp\.\s+([\d,]+\.\d\d)\s*$/m', $t),
            'total'     => self::rp('/^\s*TOTAL\s+Rp\.\s+([\d,]+\.\d\d)\s*$/m', $t),
            'denda'     => self::rp('/Subtotal Denda\s+Rp\.\s+([\d,]+\.\d\d)/', $t),
            'bayar'     => self::rp('/Pembayaran Diterima\s+Rp\.\s+([\d,]+\.\d\d)/', $t),
            'rekening'  => preg_replace('/\D/', '', (string) self::ambil('/A\/C\.\s*([\d-]+)/', $t)),
            'atas_nama' => self::ambil('/transfer ke\s*:\s*\n\s*(.+?)\s*\n/', $t),
        ];

        // Listrik + PPN dan Air + PPN
        preg_match_all('/Subtotal\s+Biaya\s+(?:Listrik|Air)\s+Rp\.\s+([\d,]+\.\d\d)\s*\n\s*PPN\s+Rp\.\s+([\d,]+\.\d\d)/', $t, $m);
        $d['listrik_air'] = count($m[1]) === 2 ? array_sum(array_map([self::class, 'angka'], array_merge($m[1], $m[2]))) : null;

        // Subtotal pertama = tagihan sebelumnya, terakhir = jumlah sebelum materai
        preg_match_all('/^\s*Subtotal\s+Rp\.\s+([\d,]+\.\d\d)\s*$/m', $t, $m);
        $d['sebelumnya'] = count($m[1]) >= 2 ? self::angka($m[1][0]) : null;
        $d['subtotal']   = count($m[1]) >= 2 ? self::angka(end($m[1])) : null;

        foreach (['no', 'unit', 'pemilik', 'tanggal', 'tempo', 'ipl', 'listrik_air', 'materai', 'total', 'sebelumnya', 'denda', 'bayar'] as $k) {
            if ($d[$k] === null) {
                return ['jenis' => 'lain', 'pesan' => 'Invoice Arandra, tetapi formatnya berbeda dari biasanya sehingga tidak terbaca lengkap.'];
            }
        }
        $d['hitungan_cocok'] = $d['ipl'] + $d['listrik_air'] + $d['materai'] + $d['sebelumnya'] + $d['denda'] - $d['bayar'] === $d['total'];

        return $d;
    }

    private static function faktur(string $t): array
    {
        $rp = function (string $awal) use ($t) {
            return preg_match('/^\s*' . $awal . '[^\n]*?\s([\d.]+,\d\d)\s*$/m', $t, $m)
                ? (int) round((float) str_replace(['.', ','], ['', '.'], $m[1])) : null;
        };
        $jual = $rp('Harga Jual \/ Penggantian \/ Uang Muka \/ Termin');
        $ppn  = $rp('Jumlah PPN \(');

        return [
            'jenis'   => 'faktur',
            'no'      => self::ambil('/Referensi:\s*(\w+)/', $t),
            'pembeli' => self::ambil('/Pembeli Barang Kena Pajak.*?Nama\s*:\s*(.+?)\s*\n/s', $t),
            'nilai'   => $jual === null || $ppn === null ? null : $jual + $ppn,
        ];
    }

    private static function ambil(string $re, string $t): ?string
    {
        return preg_match($re, $t, $m) && isset($m[1]) && trim($m[1]) !== '' ? trim($m[1]) : null;
    }

    private static function rp(string $re, string $t): ?int
    {
        return preg_match($re, $t, $m) ? self::angka($m[1]) : null;
    }

    private static function angka(string $s): int
    {
        return (int) round((float) str_replace(',', '', $s));
    }

    /** "06 July 2026" / "6 Juli 2026" -> "2026-07-06" */
    private static function tanggal(?string $s): ?string
    {
        if (! $s || ! preg_match('/^(\d{1,2}) (\w+) (\d{4})$/', $s, $m)) {
            return null;
        }
        $bulan = self::BULAN[strtolower($m[2])] ?? (date_parse($m[2])['month'] ?: null);

        return $bulan && checkdate((int) $bulan, (int) $m[1], (int) $m[3])
            ? Carbon::create((int) $m[3], (int) $bulan, (int) $m[1])->toDateString() : null;
    }
}
