<?php

namespace App\Support\KN;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Field kartu yang dibuat admin. Posisi & lebar dalam persen kartu, ukuran huruf dalam pt,
 * jadi hasil di layar dan PDF sama untuk semua ukuran kartu.
 */
class KN_Desain
{
    public const MAKS_FIELD = 20;
    public const MIN_SKALA  = 0.6; // teks panjang dikecilkan paling jauh sampai 60%

    public const JENIS = ['teks' => 'Teks', 'gambar' => 'Unggah gambar', 'qr' => 'QR kontak'];

    /** Pilihan huruf. Selain helvetica, filenya di resources/fonts/KN dan ditanam ke PDF. */
    public const FONT = [
        'helvetica' => 'Arial / Helvetica', 'carlito' => 'Carlito (setara Calibri)', 'inter' => 'Inter', 'lato' => 'Lato',
        'montserrat' => 'Montserrat', 'nunito' => 'Nunito', 'open-sans' => 'Open Sans', 'oswald' => 'Oswald', 'poppins' => 'Poppins',
        'raleway' => 'Raleway', 'roboto' => 'Roboto', 'source-sans-3' => 'Source Sans',
        'tinos' => 'Tinos (setara Times New Roman)', 'gelasio' => 'Gelasio (setara Georgia)', 'caladea' => 'Caladea (setara Cambria)',
        'merriweather' => 'Merriweather', 'playfair-display' => 'Playfair Display',
        'cousine' => 'Cousine (setara Courier New)', 'dancing-script' => 'Dancing Script (tulisan tangan)',
    ];

    /** Isi awal dari data karyawan. */
    public const SUMBER = [
        '' => 'Diketik pemohon', 'nama' => 'Nama karyawan', 'email' => 'Email', 'telepon' => 'Telepon kantor',
        'unit' => 'Unit kerja', 'perusahaan' => 'Perusahaan', 'area' => 'Area kantor',
    ];

    /** Arti field di dalam QR kontak (vCard). */
    public const KONTAK = [
        '' => 'Tidak masuk QR', 'FN' => 'Nama', 'TITLE' => 'Jabatan', 'ORG' => 'Perusahaan',
        'TEL' => 'Telepon', 'EMAIL' => 'Email', 'URL' => 'Situs web', 'ADR' => 'Alamat',
    ];

    /** Bersihkan kiriman editor; nilai di luar batas dirapikan, isian yang salah ditolak. */
    public static function bersihkan(mixed $mentah): array
    {
        if (!is_array($mentah) || !array_is_list($mentah)) {
            self::gagal('Data field tidak terbaca. Muat ulang halaman lalu coba lagi.');
        }
        if (count($mentah) > self::MAKS_FIELD) {
            self::gagal('Maksimal ' . self::MAKS_FIELD . ' field per draf.');
        }

        $hasil = $id = $label = [];
        foreach ($mentah as $m) {
            $m = is_array($m) ? array_filter($m, fn ($v) => is_scalar($v)) : [];
            $f = [
                'id'    => (string) ($m['id'] ?? ''),
                'label' => trim((string) ($m['label'] ?? '')),
                'jenis' => (string) ($m['jenis'] ?? ''),
                'sisi'  => ($m['sisi'] ?? '') === 'belakang' ? 'belakang' : 'depan',
                'wajib' => !empty($m['wajib']),
                'x'     => self::angka($m['x'] ?? 5, 0, 98),
                'y'     => self::angka($m['y'] ?? 5, 0, 98),
                'w'     => self::angka($m['w'] ?? 40, 3, 100),
            ];
            $f['x'] = round(min($f['x'], 100 - $f['w']), 2); // tidak keluar dari tepi kanan kartu
            if (!preg_match('/^f[a-z0-9]{1,12}$/', $f['id']) || isset($id[$f['id']]) || !isset(self::JENIS[$f['jenis']])) {
                self::gagal('Data field tidak valid. Muat ulang halaman lalu coba lagi.');
            }
            if ($f['label'] === '' || mb_strlen($f['label']) > 40) {
                self::gagal('Nama field wajib diisi, maksimal 40 huruf.');
            }
            if (isset($label[mb_strtolower($f['label'])])) {
                self::gagal('Nama field "' . $f['label'] . '" dipakai dua kali.');
            }
            $id[$f['id']] = $label[mb_strtolower($f['label'])] = true;

            if ($f['jenis'] === 'teks') {
                $warna = (string) ($m['warna'] ?? '');
                $f += [
                    'font'   => isset(self::FONT[$m['font'] ?? '']) ? (string) $m['font'] : 'helvetica',
                    'ukuran' => self::angka($m['ukuran'] ?? 9, 4, 40),
                    'warna'  => preg_match('/^#[0-9a-f]{6}$/i', $warna) ? $warna : '#111111',
                    'tebal'  => !empty($m['tebal']),
                    'rata'   => in_array($m['rata'] ?? '', ['center', 'right'], true) ? $m['rata'] : 'left',
                    'sumber' => isset(self::SUMBER[$m['sumber'] ?? '']) ? (string) ($m['sumber'] ?? '') : '',
                    'kontak' => isset(self::KONTAK[$m['kontak'] ?? '']) ? (string) ($m['kontak'] ?? '') : '',
                ];
            } elseif ($f['jenis'] === 'qr') {
                $f['wajib'] = false; // pemohon selalu boleh memilih tanpa QR
            }
            $hasil[] = $f;
        }

        $kontak = array_column($hasil, 'kontak');
        if (in_array('qr', array_column($hasil, 'jenis'), true)
            && (!in_array('FN', $kontak, true) || !array_intersect(['TEL', 'EMAIL'], $kontak))) {
            self::gagal('QR kontak butuh field teks yang ditandai sebagai Nama, dan satu lagi sebagai Telepon atau Email (pilihan "Isi QR").');
        }

        return $hasil;
    }

    /** Isi awal formulir pemohon. */
    public static function isiAwal(array $fields, User $user): array
    {
        $hcis = KN_Akses::hcis($user);
        $data = [
            'nama' => $user->name, 'email' => $user->email, 'telepon' => $user->office_mobile,
            'unit' => $hcis?->unit, 'perusahaan' => $hcis?->company_name, 'area' => $hcis?->office_area,
        ];
        $isi = [];
        foreach ($fields as $f) {
            if ($f['jenis'] === 'teks' && $f['sumber'] !== '') {
                $isi[$f['id']] = mb_substr(trim((string) ($data[$f['sumber']] ?? '')), 0, 80);
            }
        }

        return $isi;
    }

    /** vCard 3.0: dipindai kamera HP lalu muncul pilihan simpan kontak. null bila belum ada nama. */
    public static function vcard(array $fields, array $isi): ?string
    {
        $nilai = [];
        foreach ($fields as $f) {
            $v = trim((string) ($isi[$f['id']] ?? ''));
            if ($f['jenis'] === 'teks' && $f['kontak'] !== '' && $v !== '') {
                $nilai[$f['kontak']][] = str_replace(["\r\n", "\n", "\r"], ' ', $v);
            }
        }
        if (empty($nilai['FN'])) {
            return null;
        }

        $esc   = fn (string $s) => addcslashes($s, '\\,;');
        $nama  = preg_split('/\s+/u', $nilai['FN'][0]);
        $akhir = count($nama) > 1 ? array_pop($nama) : '';
        $baris = ['BEGIN:VCARD', 'VERSION:3.0', 'N:' . $esc($akhir) . ';' . $esc(implode(' ', $nama)) . ';;;', 'FN:' . $esc($nilai['FN'][0])];
        foreach (['TITLE', 'ORG'] as $k) {
            if (isset($nilai[$k])) {
                $baris[] = $k . ':' . $esc($nilai[$k][0]);
            }
        }
        foreach ($nilai['TEL'] ?? [] as $v) {
            $baris[] = 'TEL;TYPE=WORK:' . preg_replace('/[^0-9+*#]/', '', $v);
        }
        foreach ($nilai['EMAIL'] ?? [] as $v) {
            $baris[] = 'EMAIL:' . $esc($v);
        }
        foreach ($nilai['URL'] ?? [] as $v) {
            $baris[] = 'URL:' . $v;
        }
        foreach ($nilai['ADR'] ?? [] as $v) {
            $baris[] = 'ADR;TYPE=WORK:;;' . $esc($v) . ';;;;';
        }
        $baris[] = 'END:VCARD';

        return implode("\r\n", $baris);
    }

    /** SVG QR dengan bingkai putih supaya tetap terbaca di atas desain gelap. */
    public static function qr(string $teks): string
    {
        return (string) QrCode::format('svg')->encoding('UTF-8')->size(300)->margin(3)->errorCorrection('L')->generate($teks);
    }

    /** Data untuk penggambar kartu di browser (KN_script). $url: fn(kunci) => alamat gambar. */
    public static function layar(array $desain, array $isi, callable $url): array
    {
        $gambar = [];
        foreach ($desain['fields'] as $f) {
            if ($f['jenis'] === 'gambar' && !empty($isi[$f['id']])) {
                $gambar[$f['id']] = $url($f['id']);
            } elseif ($f['jenis'] === 'qr' && !empty($isi[$f['id']]) && ($v = self::vcard($desain['fields'], $isi))) {
                $gambar[$f['id']] = 'data:image/svg+xml;base64,' . base64_encode(self::qr($v));
            }
        }

        return [
            'lebar'  => $desain['lebar'],
            'tinggi' => $desain['tinggi'],
            'fields' => $desain['fields'],
            'isi'    => (object) $isi,
            'gambar' => (object) $gambar,
            'latar'  => [
                'depan'    => $desain['kosong_depan'] ? $url('kosong_depan') : null,
                'belakang' => $desain['kosong_belakang'] ? $url('kosong_belakang') : null,
            ],
        ];
    }

    public static function fileFont(string $font, bool $tebal): string
    {
        return resource_path('fonts/KN/KN_' . $font . ($tebal ? '-700' : '-400') . '.ttf');
    }

    private static function angka(mixed $v, float $min, float $maks): float
    {
        return round(min($maks, max($min, is_numeric($v) ? (float) $v : $min)), 2);
    }

    private static function gagal(string $pesan): never
    {
        throw ValidationException::withMessages(['fields' => $pesan]);
    }
}
