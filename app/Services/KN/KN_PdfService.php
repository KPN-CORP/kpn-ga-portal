<?php

namespace App\Services\KN;

use App\Models\KN\KN_Pengajuan;
use App\Services\FileCacheService;
use App\Support\KN\KN_Desain;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/** Kartu siap cetak: halaman 1 depan, halaman 2 belakang, ukuran halaman = ukuran kartu. */
class KN_PdfService
{
    private const MM_KE_PT = 72 / 25.4;

    public function __construct(private FileCacheService $cache)
    {
    }

    public function buat(KN_Pengajuan $p): \Barryvdh\DomPDF\PDF
    {
        $desain = $p->desain;
        $berkas = [$desain['kosong_depan'], $desain['kosong_belakang']];
        foreach ($desain['fields'] as $f) {
            if ($f['jenis'] === 'gambar' && !empty($p->isi[$f['id']])) {
                $berkas[] = $p->isi[$f['id']];
            }
        }
        $this->cache->pastikanSemuaAda(array_map(fn ($b) => 'private/' . $b, $berkas));

        $pdf    = $this->siapkan($desain['fields'], ['isRemoteEnabled' => false, 'dpi' => 300]);
        $ukuran = fn (array $f, string $teks) => $this->ukuranHuruf($pdf, $f, $teks, $desain['lebar']);

        return $pdf->loadView('KN_kartunama.KN_kartu_pdf', [
            'desain' => $desain,
            'isi'    => $p->isi,
            'gambar' => fn (string $path) => $this->dataUri($path),
            'qr'     => fn () => ($v = KN_Desain::vcard($desain['fields'], $p->isi))
                ? 'data:image/svg+xml;base64,' . base64_encode(KN_Desain::qr($v)) : null,
            'ukuran' => $ukuran,
            'geser'  => fn (array $f, string $teks) => self::geserBaris($pdf, $f, $ukuran($f, $teks)),
            'huruf'  => fn (array $f) => self::huruf($f),
            'lebar'  => fn (array $f, string $src) => self::lebarGambar($desain, $f, $src),
        ])->setPaper([0, 0, $desain['lebar'] * self::MM_KE_PT, $desain['tinggi'] * self::MM_KE_PT]);
    }

    /**
     * dompdf menaruh garis dasar huruf di 0,8 x tinggi baris, dan tinggi baris ikut tinggi bawaan font.
     * Geser supaya garis dasarnya 0,92 x ukuran huruf seperti di browser (line-height 1.15, lihat KN_styles).
     */
    private static function geserBaris(\Barryvdh\DomPDF\PDF $pdf, array $f, float $ukuran): float
    {
        $metrik = $pdf->getDomPDF()->getFontMetrics();
        $tinggi = $metrik->getFontHeight($metrik->getFont(self::huruf($f), $f['tebal'] ? 'bold' : 'normal'), $ukuran);

        return round(0.92 * $ukuran - 0.8 * 1.15 * $tinggi, 2);
    }

    private static function huruf(array $f): string
    {
        $font = $f['font'] ?? 'helvetica';

        return $font === 'helvetica' ? $font : 'kn_' . $font;
    }

    /** PDF dengan huruf yang dipakai desain sudah terdaftar. Hasil olahan dompdf disimpan di cache. */
    private function siapkan(array $fields, array $opsi = []): \Barryvdh\DomPDF\PDF
    {
        $dir = storage_path('framework/cache/KN_font');
        File::ensureDirectoryExists($dir, 0775);
        $pdf    = Pdf::setOption($opsi + ['fontDir' => $dir, 'fontCache' => $dir]);
        $dompdf = $pdf->getDomPDF();
        $metrik = $dompdf->getFontMetrics();

        $kunci = fopen($dir . '/.kunci', 'c'); // daftar font satu file bersama: jangan ditulis dua proses sekaligus
        flock($kunci, LOCK_EX);
        try {
            $metrik->setOptions($dompdf->getOptions());
            $metrik->loadFontFamilies();
            foreach ($fields as $f) {
                if ($f['jenis'] !== 'teks' || self::huruf($f) === 'helvetica') {
                    continue;
                }
                $gaya = ['family' => self::huruf($f), 'weight' => $f['tebal'] ? 'bold' : 'normal', 'style' => 'normal'];
                if (!$metrik->registerFont($gaya, 'file://' . KN_Desain::fileFont($f['font'], $f['tebal']))) {
                    throw new \RuntimeException('Font kartu nama gagal dimuat: ' . $f['font']);
                }
            }
        } finally {
            flock($kunci, LOCK_UN);
            fclose($kunci);
        }

        return $pdf;
    }

    /** Label field yang teksnya tetap tidak muat walau sudah dikecilkan. */
    public function tidakMuat(array $desain, array $isi): array
    {
        $pdf   = $this->siapkan($desain['fields']);
        $label = [];
        foreach ($desain['fields'] as $f) {
            $teks = (string) ($isi[$f['id']] ?? '');
            if ($f['jenis'] === 'teks' && $teks !== '' && $this->skala($pdf, $f, $teks, $desain['lebar']) < KN_Desain::MIN_SKALA) {
                $label[$f['id']] = $f['label'];
            }
        }

        return $label;
    }

    /** Lebar gambar dalam mm; gambar yang tinggi dikecilkan supaya tidak terpotong tepi bawah kartu. */
    public static function lebarGambar(array $desain, array $f, string $src): float
    {
        $lebar = $f['w'] / 100 * $desain['lebar'];
        $rasio = 1; // QR selalu persegi
        if ($f['jenis'] === 'gambar' && ($u = getimagesizefromstring(base64_decode(substr($src, strpos($src, ',') + 1))))) {
            $rasio = $u[0] / $u[1];
        }

        return round(min($lebar, (100 - $f['y']) / 100 * $desain['tinggi'] * $rasio), 2);
    }

    private function ukuranHuruf(\Barryvdh\DomPDF\PDF $pdf, array $f, string $teks, float $lebar): float
    {
        return round($f['ukuran'] * max(KN_Desain::MIN_SKALA, min(1, $this->skala($pdf, $f, $teks, $lebar))), 2);
    }

    private function skala(\Barryvdh\DomPDF\PDF $pdf, array $f, string $teks, float $lebar): float
    {
        $metrik  = $pdf->getDomPDF()->getFontMetrics();
        $panjang = $metrik->getTextWidth($teks, $metrik->getFont(self::huruf($f), $f['tebal'] ? 'bold' : 'normal'), $f['ukuran']);

        return $panjang > 0 ? ($f['w'] / 100 * $lebar * self::MM_KE_PT) / $panjang : 1;
    }

    private function dataUri(string $path): ?string
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404, 'Gambar desain tidak ada di server ini.');

        return 'data:' . (str_ends_with($path, '.png') ? 'image/png' : 'image/jpeg') . ';base64,' . base64_encode($disk->get($path));
    }
}
