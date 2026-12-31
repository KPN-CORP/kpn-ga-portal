<?php

namespace App\Services\Memos;

use App\Models\Memos\MemoNumberSetting;
use App\Models\Memos\Memos;
use App\Models\Memos\MemosAttachments;
use App\Models\Memos\MemosItems;
use App\Models\Memos\MemoTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun invoice Arandra menjadi memo: satu memo per PT per bulan invoice, satu invoice satu baris.
 * Teks memo dan rekening diambil dari template; dari invoice hanya angka, nomor invoice, dan jatuh tempo.
 * Faktur pajak tidak dibuatkan memo: dipakai mencocokkan nilai dan ikut menjadi lampiran.
 */
class ArandraMemoBuilder
{
    /** cari = nama di PDF, ganti = penulisan di template yang disesuaikan ke PT lain. */
    private const PT = [
        'thip'    => ['cari' => '/TH\s+INDO/i', 'singkat' => 'PT. THIP', 'nama' => 'PT. TH Indo Plantations', 'ganti' => '/PT\.?\s*(THIP|TH Indo Plantations?)\b/i'],
        'eup'     => ['cari' => '/ENERGI\s+UNGGUL/i', 'singkat' => 'PT. EUP', 'nama' => 'PT. Energi Unggul Persada', 'ganti' => '/PT\.?\s*(EUP|Energi Unggul Persada)\b/i'],
        'cemindo' => ['cari' => '/CEMINDO/i', 'singkat' => 'PT. Cemindo Gemilang', 'nama' => 'PT. Cemindo Gemilang Tbk', 'ganti' => '/PT\.?\s*Cemindo(\s+Gemilang)?(\s+Tbk)?\b/i'],
    ];

    /** Dipakai bila user tidak punya template Arandra. Isinya sama dengan template Arandra THIP. */
    private const BAWAAN = [
        'perihal'          => 'Pengajuan Pembayaran IPL, Listrik & Air Apartemen PT. THIP',
        'kepada'           => 'Head Finance & Accounting',
        'dari'             => 'GA Corporate',
        'paragraf_pembuka' => 'Mohon dapat di sediakan dana sebesar **Rp {total}, -** untuk Biaya IPL, Listrik & Air Apartemen Arandra sebagai berikut :',
        'instruksi'        => 'Adapun biaya tersebut merupakan alokasi **PT. TH Indo Plantations** Biaya tersebut mohon dapat dibayarkan Sebelum 1 Januari 2026, ke rekening sebagai berikut:',
        'penutup'          => 'Demikian atas kerjasamanya, kami ucapkan terima kasih.',
        'bank'             => 'Bank BCA',
        'keterangan_label' => 'Nama',
    ];

    private const KOLOM_BAWAAN = ['IPL & Sinking Fund', 'Listrik & Air', 'Materai', 'Inv'];

    /**
     * @param  Collection<int, array{nama:string, path:string, isi:array}>  $berkas  isi = hasil ArandraInvoiceReader::baca()
     * @return array{memo: Collection, lain: Collection, faktur_lepas: Collection}
     */
    public function susun(Collection $berkas, User $user): array
    {
        $invoice = $berkas->where('isi.jenis', 'invoice');
        $faktur  = $berkas->where('isi.jenis', 'faktur')->groupBy('isi.no');
        $lama    = $this->baris($invoice, $user);
        $template = MemoTemplate::usableBy($user)->orderByDesc('id')->get();

        $memo = $invoice->groupBy(fn ($b) => $this->kodePt($b['isi']['pemilik']) . '|' . substr($b['isi']['tanggal'], 0, 7))
            ->map(fn ($g, $kunci) => $this->memo((string) $kunci, $g, $faktur, $template, $lama))
            ->sortBy('judul')->values();

        return [
            'memo'         => $memo,
            'lain'         => $berkas->where('isi.jenis', 'lain')->values(),
            // Faktur yang invoicenya tidak ikut diupload
            'faktur_lepas' => $berkas->where('isi.jenis', 'faktur')->whereNotIn('isi.no', $invoice->pluck('isi.no')->all())->values(),
        ];
    }

    private function memo(string $kunci, Collection $berkas, Collection $faktur, Collection $template, array $lama): array
    {
        [$kode, $bulan] = explode('|', $kunci);
        $contoh = $berkas->first()['isi'];
        $pt = self::PT[$kode] ?? ['singkat' => $contoh['pemilik'], 'nama' => $contoh['pemilik']];
        [$t, $asal] = $this->template($template, $kode, $contoh['rekening']);
        $catatan = [];

        // Invoice yang terupload dua kali cukup satu baris
        $unik = $berkas->unique('isi.no');
        if ($unik->count() < $berkas->count()) {
            $catatan[] = 'File invoice terupload dua kali, dipakai satu: ' . $berkas->pluck('isi.no')->duplicates()->unique()->implode(', ') . '.';
        }

        $namaTemplate = $asal === $kode ? collect($t['items'] ?? [])->pluck('keterangan')->filter()->values() : collect();
        $urutan = $namaTemplate->map(fn ($n) => $this->unit($n))->flip();
        $unik = $unik->sortBy(fn ($b) => sprintf('%05d%s', $urutan[$b['isi']['unit']] ?? 99999, $b['isi']['unit']))->values();

        $kolom = $t['dynamic_columns_definition'] ?: self::KOLOM_BAWAAN;
        $baris = $unik->map(function ($b) use ($kolom, $namaTemplate, $lama) {
            $i = $b['isi'];

            return [
                'keterangan'      => $lama['nama'][$i['unit']] ?? $namaTemplate->first(fn ($n) => $this->unit($n) === $i['unit']) ?? $i['unit'],
                'dynamic_columns' => array_map(fn ($k) => $this->nilaiKolom((string) $k, $i), $kolom),
                'tagihan'         => $i['total'],
            ];
        });

        $adaFaktur = $faktur->isNotEmpty();
        $lampiran = collect();
        $tanpaFaktur = [];
        foreach ($unik as $b) {
            $i = $b['isi'];
            $lampiran->push($b);
            if (! $i['hitungan_cocok']) {
                $catatan[] = "{$i['unit']}: rincian invoice tidak sama dengan totalnya, periksa PDF-nya.";
            }
            if ($i['sebelumnya'] || $i['denda'] || $i['bayar']) {
                $catatan[] = "{$i['unit']}: ada tagihan sebelumnya Rp " . $this->rp($i['sebelumnya']) . ', denda Rp ' . $this->rp($i['denda']) . ', pembayaran diterima Rp ' . $this->rp($i['bayar']) . '. Pastikan tidak terbayar dua kali.';
            }
            if (preg_match('/\bIB\d{8}\b/', $b['nama'], $m) && $m[0] !== $i['no']) {
                $catatan[] = "{$i['unit']}: nama file tertulis {$m[0]}, nomor di dalam invoice {$i['no']}. Yang dipakai nomor di dalam invoice.";
            }
            if (isset($lama['memo'][$i['no']])) {
                $catatan[] = "{$i['unit']}: invoice {$i['no']} sudah ada di " . $lama['memo'][$i['no']] . '.';
            }
            $f = $faktur->get($i['no'])?->first();
            if ($f) {
                $lampiran->push($f);
                // Sinking fund tidak kena PPN, jadi bisa tidak tercantum di faktur
                if (! in_array($f['isi']['nilai'], [$i['subtotal'], $i['subtotal'] - (int) $i['sinking']], true)) {
                    $catatan[] = "{$i['unit']}: nilai faktur pajak Rp " . $this->rp((int) $f['isi']['nilai']) . ' berbeda dari invoice Rp ' . $this->rp($i['subtotal']) . '.';
                }
            } else {
                $tanpaFaktur[] = $i['unit'];
            }
        }
        if ($adaFaktur && $tanpaFaktur && count($tanpaFaktur) < $unik->count()) {
            $catatan[] = 'Faktur pajak belum ada: ' . implode(', ', $tanpaFaktur) . '.';
        }
        $kurang = $urutan->keys()->diff($unik->pluck('isi.unit'));
        if ($kurang->isNotEmpty()) {
            $catatan[] = 'Unit di template yang invoicenya tidak ada: ' . $kurang->implode(', ') . '. Wajar bila bulan ini unit itu tidak ditagih.';
        }

        // Rekening tetap dari template; perbedaan dengan invoice diberitahukan, tidak diganti diam-diam
        $rekTemplate = preg_replace('/\D/', '', (string) $t['no_rek']);
        foreach ($unik->pluck('isi.rekening')->unique() as $r) {
            if ($r !== $rekTemplate) {
                $catatan[] = "No. rekening di invoice ($r) berbeda dari yang dipakai memo ({$t['no_rek']}).";
            }
        }
        $huruf = fn ($s) => preg_replace('/[^A-Z]/', '', strtoupper((string) $s));
        if ($contoh['atas_nama'] && $huruf($contoh['atas_nama']) !== $huruf($t['atas_nama'])) {
            $catatan[] = "Nama penerima di invoice \"{$contoh['atas_nama']}\", di template \"{$t['atas_nama']}\".";
        }

        $tempo = Carbon::parse($unik->min('isi.tempo'))->locale('id')->isoFormat('D MMMM Y');
        $instruksi = preg_replace('/(sebelum\s+(?:tanggal\s+)?)\d{1,2}\s+\p{L}+\s+\d{4}/iu', '${1}' . $tempo, (string) $t['instruksi'], -1, $n);
        if (! $n) {
            $catatan[] = "Kalimat batas bayar tidak ditemukan di template. Jatuh tempo invoice: $tempo.";
        }
        if (! isset(self::PT[$kode])) {
            $catatan[] = 'Pemilik unit ini bukan PT yang dikenal, jadi tidak dicentang otomatis.';
        }

        return [
            'kunci'    => md5($kunci),
            'judul'    => $pt['singkat'],
            'bulan'    => Carbon::parse($bulan . '-01')->locale('id')->isoFormat('MMMM Y'),
            'tempo'    => $tempo,
            'pilih'    => isset(self::PT[$kode]) && ! $unik->contains(fn ($b) => isset($lama['memo'][$b['isi']['no']])),
            'template' => $t['name'] ?? null,
            'kolom'    => $kolom,
            'baris'    => $baris,
            'total'    => $baris->sum('tagihan'),
            'catatan'  => $catatan,
            'lampiran' => $lampiran->values(),
            'isi'      => [
                'perihal'          => $this->gantiPt((string) $t['perihal'], $asal, $pt['singkat']),
                'kepada'           => $t['kepada'],
                'dari'             => $t['dari'],
                'paragraf_pembuka' => $this->gantiPt((string) $t['paragraf_pembuka'], $asal, $pt['singkat']),
                'instruksi'        => $this->gantiPt($instruksi, $asal, $pt['nama']),
                'penutup'          => $t['penutup'],
                'bank'             => $t['bank'],
                'atas_nama'        => $t['atas_nama'],
                'no_rek'           => $t['no_rek'],
                'keterangan_label' => $t['keterangan_label'] ?: 'Nama',
                'signers'          => $t['signers'] ?? null,
            ],
        ];
    }

    /** Simpan sebagai memo DRAFT beserta lampirannya. */
    public function buat(array $m, User $user): Memos
    {
        $signer = MemoNumberSetting::resolveSigner($user);
        $disalin = [];

        try {
            return DB::transaction(function () use ($m, $user, $signer, &$disalin) {
                $memo = Memos::create($m['isi'] + [
                    'sertakan_rekening'          => true,
                    'penandatangan'              => $signer['penandatangan'],
                    'jabatan'                    => (string) $signer['jabatan'],
                    'total_amount'               => $m['total'],
                    'show_total'                 => true,
                    'show_items'                 => true,
                    'show_letterhead'            => true,
                    'dynamic_columns_definition' => $m['kolom'],
                    'status'                     => 'draft',
                    'business_unit'              => $user->getBusinessUnitAttribute(),
                    'created_by'                 => $user->id,
                    'expires_at'                 => now()->addDays(Memos::DRAFT_TTL_DAYS),
                ]);
                foreach ($m['baris'] as $n => $b) {
                    MemosItems::create(['memo_id' => $memo->id, 'nama' => $b['keterangan'], 'dynamic_columns' => $b['dynamic_columns'], 'tagihan' => $b['tagihan'], 'sort_order' => $n]);
                }
                foreach ($m['lampiran'] as $l) {
                    $tujuan = 'memos/' . $memo->id . '/' . basename($l['path']);
                    if (! Storage::disk(MemosAttachments::DISK)->copy($l['path'], $tujuan)) {
                        throw new \RuntimeException('Lampiran gagal disimpan: ' . $l['nama']);
                    }
                    $disalin[] = $tujuan;
                    MemosAttachments::create(['memo_id' => $memo->id, 'file_path' => $tujuan, 'original_name' => $l['nama'], 'mime_type' => 'application/pdf', 'is_checked' => false]);
                }

                return $memo;
            });
        } catch (\Throwable $e) {
            Storage::disk(MemosAttachments::DISK)->delete($disalin);
            throw $e;
        }
    }

    private function kodePt(string $pemilik): string
    {
        foreach (self::PT as $kode => $pt) {
            if (preg_match($pt['cari'], $pemilik)) {
                return $kode;
            }
        }

        return str_replace('|', ' ', $pemilik);
    }

    /**
     * Template Arandra milik PT ini; kalau belum ada, template Arandra PT lain yang nama PT-nya disesuaikan.
     *
     * @return array{0:array, 1:string}  [isi template, kode PT asal template]
     */
    private function template(Collection $template, string $kode, string $rekening): array
    {
        $arandra = $template->filter(fn ($t) => $rekening !== '' && preg_replace('/\D/', '', (string) $t->no_rek) === $rekening
            && collect($t->dynamic_columns_definition)->contains(fn ($k) => preg_match('/listrik|IPL/i', (string) $k)));
        $asal = fn ($t) => collect(self::PT)->search(fn ($pt) => preg_match($pt['ganti'], $t->instruksi . ' ' . $t->perihal . ' ' . $t->name) === 1);
        $pilih = $arandra->first(fn ($t) => $asal($t) === $kode) ?? $arandra->first(fn ($t) => $asal($t) !== false);
        if ($pilih) {
            return [$pilih->toArray(), $asal($pilih)];
        }

        return [self::BAWAAN + ['name' => null, 'dynamic_columns_definition' => null, 'items' => [], 'signers' => null,
            'atas_nama' => 'PT. Cempaka Sinergy Realty', 'no_rek' => '504-0900-006'], 'thip'];
    }

    private function gantiPt(string $teks, string $asal, string $tujuan): string
    {
        return preg_replace_callback(self::PT[$asal]['ganti'], fn () => $tujuan, $teks);
    }

    private function nilaiKolom(string $kolom, array $i): string
    {
        return match (true) {
            (bool) preg_match('/\binv/i', $kolom)          => $i['no'],
            (bool) preg_match('/ipl|sinking/i', $kolom)     => $this->rpAtauKosong($i['ipl']),
            (bool) preg_match('/listrik|\bair\b/i', $kolom) => $this->rpAtauKosong($i['listrik_air']),
            (bool) preg_match('/mat[e]?rai/i', $kolom)      => $this->rpAtauKosong($i['materai']),
            default                                        => '',
        };
    }

    /**
     * Dari memo yang sudah ada: nama baris terakhir per unit (supaya koreksi nama ikut dipakai lagi)
     * dan invoice yang sudah pernah dibuatkan memo.
     *
     * @return array{nama: array<string,string>, memo: array<string,string>}
     */
    private function baris(Collection $invoice, User $user): array
    {
        $hasil = ['nama' => [], 'memo' => []];
        if ($invoice->isEmpty()) {
            return $hasil;
        }
        $terlihat = Memos::viewable($user)->pluck('memo_number', 'id');
        $no = $invoice->pluck('isi.no')->unique();
        $unit = $invoice->pluck('isi.unit')->unique();
        $baris = MemosItems::where(function ($q) use ($no, $unit) {
            $no->each(fn ($n) => $q->orWhere('dynamic_columns', 'like', "%$n%"));
            $unit->each(fn ($u) => $q->orWhere('nama', 'like', "$u%"));
        })->orderBy('id')->get(['id', 'memo_id', 'nama', 'dynamic_columns']);

        foreach ($baris as $b) {
            $boleh = $terlihat->has($b->memo_id);
            $u = $this->unit((string) $b->nama);
            if ($boleh && $unit->contains($u) && trim((string) $b->nama) !== $u) {
                $hasil['nama'][$u] = $b->nama;
            }
            foreach ($no as $n) {
                if (in_array($n, (array) $b->dynamic_columns, true)) {
                    $hasil['memo'][$n] = $boleh ? 'memo ' . ($terlihat[$b->memo_id] ?: 'draf #' . $b->memo_id) : 'memo milik orang lain';
                }
            }
        }

        return $hasil;
    }

    /** "V2519 Eko Sulistiowati - THIP" -> "V2519" */
    private function unit(string $nama): string
    {
        return preg_split('/\s+/', trim($nama))[0] ?? '';
    }

    private function rp(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private function rpAtauKosong(int $n): string
    {
        return $n ? $this->rp($n) : '';
    }
}
