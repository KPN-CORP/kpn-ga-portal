<?php

namespace App\Services\Memos;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Membaca draf memo (.docx) lalu menebak isian template:
 * kepada, dari, perihal, paragraf pembuka, tabel rincian, instruksi, rekening, tanda tangan.
 *
 * Hanya memakai ZipArchive + DOMDocument bawaan PHP (tanpa library tambahan).
 * Hasilnya SARAN: superadmin selalu melihat & boleh mengoreksi sebelum template disimpan.
 * Nomor & tanggal memo sengaja TIDAK diambil (nomor dibuat sistem saat submit).
 */
class MemoDocxTemplateParser
{
    private const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const MAX_BYTES = 5 * 1024 * 1024;

    /** @return array<string,mixed> */
    public function parse(string $path, ?string $originalName = null): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif di server.');
        }
        if (filesize($path) > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran file terlalu besar (maks 5 MB).');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File bukan .docx yang valid.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new RuntimeException('Isi dokumen Word tidak ditemukan.');
        }

        $blocks = $this->readBlocks($xml);

        return $this->interpret($blocks, $originalName);
    }

    /**
     * Urutan isi dokumen: ['type'=>'p','text'=>..] atau ['type'=>'table','rows'=>[[cell,...],...]]
     */
    private function readBlocks(string $xml): array
    {
        $dom = new DOMDocument();
        // LIBXML_NONET + tanpa LIBXML_NOENT: cegah XXE dari file upload.
        if (!@$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
            throw new RuntimeException('Isi dokumen Word tidak bisa dibaca.');
        }
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('w', self::W_NS);

        $body = $xp->query('/w:document/w:body')->item(0);
        if (!$body) {
            throw new RuntimeException('Body dokumen Word kosong.');
        }

        $blocks = [];
        foreach ($body->childNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            if ($node->localName === 'p') {
                $blocks[] = ['type' => 'p', 'text' => $this->paragraphText($node, $xp)];
            } elseif ($node->localName === 'tbl') {
                $rows = [];
                foreach ($xp->query('./w:tr', $node) as $tr) {
                    $cells = [];
                    foreach ($xp->query('./w:tc', $tr) as $tc) {
                        $parts = [];
                        foreach ($xp->query('./w:p', $tc) as $p) {
                            $parts[] = $this->paragraphText($p, $xp);
                        }
                        $cells[] = trim(implode("\n", array_filter($parts, fn ($s) => trim($s) !== '')));
                    }
                    $rows[] = $cells;
                }
                $blocks[] = ['type' => 'table', 'rows' => $rows];
            }
        }

        return $blocks;
    }

    private function paragraphText(DOMElement $p, DOMXPath $xp): string
    {
        $text = '';
        foreach ($xp->query('.//w:t | .//w:tab | .//w:br', $p) as $n) {
            if ($n->localName === 't') {
                $text .= $n->textContent;
            } elseif ($n->localName === 'tab') {
                $text .= "\t";
            } else {
                $text .= "\n";
            }
        }

        return $text;
    }

    private function interpret(array $blocks, ?string $originalName): array
    {
        $out = [
            'name' => $this->guessName($originalName),
            'kepada' => '', 'dari' => '', 'perihal' => '',
            'paragraf_pembuka' => '', 'instruksi' => '', 'penutup' => '',
            'bank' => '', 'atas_nama' => '', 'no_rek' => '',
            'sertakan_rekening' => false,
            'keterangan_label' => 'Keterangan',
            'dynamic_columns_definition' => [],
            'items' => [],
            'show_items' => true,
            'signers' => [],
            'warnings' => [],
        ];

        $afterPerihal = false;
        $seenTable = false;
        $rekeningStarted = false;
        $openerParts = [];
        $instruksiParts = [];
        $penutupParts = [];   // teks setelah rekening, termasuk kalimat "Demikian ..."
        $tailLines = [];   // baris setelah "Demikian ..." (untuk tanda tangan)
        $inTail = false;

        foreach ($blocks as $b) {
            if ($b['type'] === 'table') {
                if (!$seenTable && !$inTail) {
                    $this->readItemsTable($b['rows'], $out);
                    $seenTable = true;
                }
                continue;
            }

            $line = trim(str_replace("\r", '', $b['text']));
            if ($line === '' || preg_match('/^memorandum$/i', $line)) {
                continue;
            }

            if ($inTail) {
                $tailLines[] = $b['text'];
                continue;
            }

            // Header "Label : isi"
            if ($v = $this->field($line, '/^kepada\s*:/i')) {
                $out['kepada'] = $v;
                continue;
            }
            if ($v = $this->field($line, '/^dari\s*:/i')) {
                $out['dari'] = $v;
                continue;
            }
            if ($v = $this->field($line, '/^perihal\s*:/i')) {
                $out['perihal'] = $v;
                $afterPerihal = true;
                continue;
            }
            if (preg_match('/^(tanggal|nomor|no\.?)\s*:/i', $line)) {
                continue; // sengaja dilewati
            }

            if (!$afterPerihal) {
                continue;
            }

            // Penutup -> setelah ini tanda tangan
            if (preg_match('/^demikian\b/i', $line)) {
                $penutupParts[] = $this->oneLine($line);
                $inTail = true;
                continue;
            }

            // Rekening tujuan
            if ($v = $this->field($line, '/^no\.?\s*rek(ening)?\s*:/i')) {
                $out['no_rek'] = $v;
                $rekeningStarted = true;
                continue;
            }
            if ($v = $this->field($line, '/^(nama\s+pemilik\s+rekening|atas\s+nama|nama\s+rekening|nama)\s*:/i')) {
                $out['atas_nama'] = $v;
                $rekeningStarted = true;
                continue;
            }
            if ($v = $this->field($line, '/^(nama\s+bank|bank|rekening)\s*:/i')) {
                $out['bank'] = $v;
                $rekeningStarted = true;
                continue;
            }

            if ($rekeningStarted) {
                $penutupParts[] = $this->oneLine($line);
                continue;
            }

            // Teks bebas: sebelum tabel = pembuka, sesudah tabel = instruksi.
            if (!$seenTable) {
                $openerParts[] = $this->oneLine($line);
            } else {
                $instruksiParts[] = $this->oneLine($line);
            }
        }

        // Tanpa tabel: paragraf pertama = pembuka, sisanya = instruksi.
        if (!$seenTable && count($openerParts) > 1) {
            $instruksiParts = array_merge(array_slice($openerParts, 1), $instruksiParts);
            $openerParts = [$openerParts[0]];
        }

        $out['paragraf_pembuka'] = implode(' ', $openerParts);
        $out['instruksi'] = implode("\n", $instruksiParts);
        $out['penutup'] = implode("\n", $penutupParts);
        $out['show_items'] = $seenTable && count($out['items']) > 0;
        $out['sertakan_rekening'] = ($out['bank'] !== '' || $out['atas_nama'] !== '' || $out['no_rek'] !== '');
        $out['signers'] = $this->readSigners($tailLines);

        if (!$seenTable) {
            $out['warnings'][] = 'Tabel rincian tidak ditemukan di draf, bagian rincian dibiarkan kosong.';
        }
        if ($out['perihal'] === '') {
            $out['warnings'][] = 'Baris "Perihal" tidak terbaca, silakan isi manual.';
        }

        return $out;
    }

    private function field(string $line, string $pattern): ?string
    {
        if (!preg_match($pattern, $line, $m)) {
            return null;
        }
        $value = trim(preg_replace($pattern, '', $line, 1));

        return $value === '' ? null : $this->oneLine($value);
    }

    private function oneLine(string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /**
     * Baris pertama tabel = header. Kolom "No" dibuang, kolom keterangan = nama/keterangan/uraian,
     * kolom nominal = "Total" kalau ada, selain itu kolom ber-header jumlah/amount/tagihan/biaya terakhir.
     * Kolom sisanya jadi kolom dinamis.
     */
    private function readItemsTable(array $rows, array &$out): void
    {
        if (count($rows) < 1) {
            return;
        }
        $header = array_map(fn ($h) => $this->oneLine($h), array_shift($rows));

        $ket = null;
        $tag = null;
        foreach ($header as $i => $h) {
            if ($ket === null && preg_match('/^(nama|keterangan|uraian|deskripsi|description)\b/i', $h)) {
                $ket = $i;
            }
            if (preg_match('/^total\b/i', $h)) {
                $tag = $i;
            }
        }
        if ($tag === null) {
            foreach ($header as $i => $h) {
                if (preg_match('/(jumlah|amount|tagihan|biaya|nominal)/i', $h)) {
                    $tag = $i;
                }
            }
        }
        if ($tag === null) {
            $tag = count($header) - 1;
            $out['warnings'][] = 'Kolom nominal tidak jelas, dianggap kolom terakhir.';
        }
        if ($ket === null) {
            foreach ($header as $i => $h) {
                if ($i !== $tag && !preg_match('/^no\.?$/i', $h)) {
                    $ket = $i;
                    break;
                }
            }
        }
        if ($ket === null) {
            $ket = 0;
        }

        $dyn = [];
        foreach ($header as $i => $h) {
            if ($i === $ket || $i === $tag || preg_match('/^no\.?$/i', $h)) {
                continue;
            }
            $dyn[] = $i;
        }

        $out['keterangan_label'] = $header[$ket] !== '' ? $header[$ket] : 'Keterangan';
        $out['dynamic_columns_definition'] = array_map(fn ($i) => $header[$i], $dyn);

        foreach ($rows as $r) {
            $first = $this->oneLine($r[$ket] ?? '');
            $nominal = $r[$tag] ?? '';
            if ($first === '' && trim($nominal) === '') {
                continue;
            }
            if (preg_match('/^(total|jumlah|grand total)\b/i', $first)) {
                continue; // baris total dihitung ulang sistem
            }
            $out['items'][] = [
                'keterangan' => $first,
                'dynamic_columns' => array_map(fn ($i) => $this->oneLine($r[$i] ?? ''), $dyn),
                'tagihan' => $this->parseMoney($nominal),
            ];
        }
    }

    /** "Rp 3,123,675.00" / "3.367.303-" / "18,299,198" -> float */
    public function parseMoney(string $s): float
    {
        $s = preg_replace('/[^0-9.,]/', '', $s);
        if ($s === '' || $s === null) {
            return 0.0;
        }
        if (preg_match('/^(.*)[.,](\d{2})$/', $s, $m)) {
            $int = preg_replace('/[.,]/', '', $m[1]);

            return (float) ($int . '.' . $m[2]);
        }

        return (float) preg_replace('/[.,]/', '', $s);
    }

    /**
     * Setelah "Demikian ...": kalau ada baris label (Dibuat/Diketahui/Disetujui...) -> multi tanda tangan,
     * kalau tidak: baris nama + baris jabatan -> 1 penandatangan.
     */
    private function readSigners(array $lines): array
    {
        $lines = array_values(array_filter($lines, fn ($l) => trim($l) !== ''));
        if (!$lines) {
            return [];
        }

        $split = fn (string $l) => array_values(array_filter(
            preg_split('/\t+|\s{2,}/u', trim($l)),
            fn ($x) => trim($x) !== ''
        ));

        $labelRx = '/^(dibuat|diketahui|disetujui|menyetujui|mengetahui|diperiksa|diajukan|hormat kami)\b/i';

        $first = $split($lines[0]);
        if ($first && preg_match($labelRx, $first[0]) && !preg_match('/^hormat kami/i', $first[0])) {
            $labels = array_map(fn ($x) => rtrim(trim($x), ", :"), $first);
            $names = isset($lines[1]) ? $split($lines[1]) : [];
            $jabs = isset($lines[2]) ? $split($lines[2]) : [];
            $res = [];
            foreach ($labels as $i => $label) {
                $res[] = [
                    'label' => $label,
                    'nama' => trim($names[$i] ?? ''),
                    'jabatan' => trim($jabs[$i] ?? ''),
                ];
            }

            return \App\Models\Memos\MemoSignaturePreset::sanitizeSigners($res);
        }

        // Format 1 penandatangan: [Hormat kami,] Nama / Jabatan
        $lines = array_values(array_filter($lines, fn ($l) => !preg_match('/^hormat kami/i', trim($l))));
        if (count($lines) >= 1) {
            return \App\Models\Memos\MemoSignaturePreset::sanitizeSigners([[
                'label' => '',
                'nama' => $this->oneLine($lines[0]),
                'jabatan' => $this->oneLine($lines[1] ?? ''),
            ]]);
        }

        return [];
    }

    private function guessName(?string $originalName): string
    {
        $n = pathinfo((string) $originalName, PATHINFO_FILENAME);
        $n = str_replace(['_', '-'], ' ', $n);
        $n = preg_replace('/^memo\s*\d+\s*/i', '', $n);
        $n = trim(preg_replace('/\s+/', ' ', $n));

        return mb_substr($n !== '' ? $n : 'Template Memo', 0, 120);
    }
}
