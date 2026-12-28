<?php

namespace App\Support\KN;

use App\Models\KN\KN_Draf;

/**
 * Contoh draf bawaan. Terlihat oleh semua admin & superadmin, dipakai dengan cara diduplikat ke BU-nya.
 * Gambarnya di resources/KN_contoh: {kunci}_{kolom}.png, kolom = KN_Draf::GAMBAR.
 */
class KN_Contoh
{
    public static function semua(): array
    {
        return [
            // Alamat, telepon kantor, dan logo menyatu di gambar; pemohon hanya mengisi data dirinya
            'kpn' => [
                'nama' => 'Contoh KPN Corp', 'keterangan' => 'desain resmi KPN Corp, kantor Gama Tower', 'lebar_mm' => 90, 'tinggi_mm' => 55,
                'fields' => [
                    self::teks('fnama', 'Nama', 5.05, 41.42, 46, 9.34, '#a02f28', ['sumber' => 'nama', 'kontak' => 'FN', 'wajib' => true]),
                    self::teks('fjabatan', 'Jabatan', 5.25, 48.73, 46, 6, '#000000', ['kontak' => 'TITLE', 'wajib' => true]),
                    self::teks('funit', 'Departemen', 5.25, 53.23, 46, 6, '#000000', ['sumber' => 'unit']),
                    self::teks('ftelepon', 'Ponsel', 8.5, 69.45, 43, 6, '#000000', ['sumber' => 'telepon', 'kontak' => 'TEL', 'wajib' => true]),
                    self::teks('femail', 'Email', 8.5, 79.15, 43, 6, '#000000', ['sumber' => 'email', 'kontak' => 'EMAIL', 'wajib' => true]),
                ],
            ],
            'cemindo' => [
                'nama' => 'Contoh Cemindo Gemilang', 'keterangan' => 'desain resmi Cemindo, kantor Gama Tower', 'lebar_mm' => 90, 'tinggi_mm' => 55,
                'fields' => [
                    self::teks('fnama', 'Nama', 5.55, 43.17, 38, 8.5, '#4e4e50', ['sumber' => 'nama', 'kontak' => 'FN', 'wajib' => true]),
                    self::teks('fjabatan', 'Jabatan', 5.55, 50.4, 38, 6, '#6e6f72', ['kontak' => 'TITLE', 'wajib' => true]),
                    self::teks('ftelepon', 'Ponsel', 54.5, 58.35, 43, 6, '#6e6f72', ['sumber' => 'telepon', 'kontak' => 'TEL', 'wajib' => true]),
                    self::teks('femail', 'Email', 54.5, 68.57, 43, 6, '#6e6f72', ['sumber' => 'email', 'kontak' => 'EMAIL', 'wajib' => true]),
                ],
            ],
            'klasik' => [
                'nama' => 'Contoh Klasik', 'keterangan' => 'putih bergaris biru, QR kontak di depan', 'lebar_mm' => 90, 'tinggi_mm' => 55,
                'fields' => [
                    self::teks('fnama', 'Nama', 8, 13, 84, 15, '#12355b', ['tebal' => true, 'sumber' => 'nama', 'kontak' => 'FN', 'wajib' => true]),
                    self::teks('fjabatan', 'Jabatan', 8, 26, 84, 9, '#4b5563', ['kontak' => 'TITLE', 'wajib' => true]),
                    self::teks('fperusahaan', 'Perusahaan', 8, 50, 58, 9, '#111111', ['tebal' => true, 'sumber' => 'perusahaan', 'kontak' => 'ORG']),
                    self::teks('ftelepon', 'Telepon', 8, 62, 58, 8, '#111111', ['sumber' => 'telepon', 'kontak' => 'TEL']),
                    self::teks('femail', 'Email', 8, 72, 58, 8, '#111111', ['sumber' => 'email', 'kontak' => 'EMAIL', 'wajib' => true]),
                    self::teks('falamat', 'Alamat', 8, 82, 58, 8, '#111111', ['sumber' => 'area', 'kontak' => 'ADR']),
                    self::qr(69, 48, 25),
                    self::teks('fweb', 'Situs web', 10, 45, 80, 12, '#ffffff', ['sisi' => 'belakang', 'rata' => 'center', 'kontak' => 'URL']),
                ],
            ],
            'modern' => [
                'nama' => 'Contoh Modern', 'keterangan' => 'panel hijau dengan QR kontak, huruf Poppins', 'lebar_mm' => 90, 'tinggi_mm' => 55,
                'fields' => [
                    self::teks('fnama', 'Nama', 7, 16, 54, 13, '#0b4f41', ['font' => 'poppins', 'tebal' => true, 'sumber' => 'nama', 'kontak' => 'FN', 'wajib' => true]),
                    self::teks('fjabatan', 'Jabatan', 7, 29, 54, 8.5, '#4b5563', ['font' => 'poppins', 'kontak' => 'TITLE', 'wajib' => true]),
                    self::teks('ftelepon', 'Telepon', 7, 62, 54, 8, '#1f2937', ['font' => 'poppins', 'sumber' => 'telepon', 'kontak' => 'TEL']),
                    self::teks('femail', 'Email', 7, 73, 54, 8, '#1f2937', ['font' => 'poppins', 'sumber' => 'email', 'kontak' => 'EMAIL', 'wajib' => true]),
                    self::qr(69, 28, 27),
                    self::teks('fperusahaan', 'Perusahaan', 8, 44, 84, 14, '#ffffff', ['font' => 'poppins', 'tebal' => true, 'sisi' => 'belakang', 'rata' => 'center', 'sumber' => 'perusahaan', 'kontak' => 'ORG']),
                ],
            ],
            'elegan' => [
                'nama' => 'Contoh Elegan', 'keterangan' => 'biru tua dan emas, QR kontak di belakang', 'lebar_mm' => 90, 'tinggi_mm' => 55,
                'fields' => [
                    self::teks('fnama', 'Nama', 10, 21, 80, 16, '#e7c987', ['font' => 'playfair-display', 'tebal' => true, 'rata' => 'center', 'sumber' => 'nama', 'kontak' => 'FN', 'wajib' => true]),
                    self::teks('fjabatan', 'Jabatan', 10, 36, 80, 9, '#ffffff', ['font' => 'lato', 'rata' => 'center', 'kontak' => 'TITLE', 'wajib' => true]),
                    self::teks('ftelepon', 'Telepon', 10, 61, 80, 8, '#ffffff', ['font' => 'lato', 'rata' => 'center', 'sumber' => 'telepon', 'kontak' => 'TEL']),
                    self::teks('femail', 'Email', 10, 71, 80, 8, '#ffffff', ['font' => 'lato', 'rata' => 'center', 'sumber' => 'email', 'kontak' => 'EMAIL', 'wajib' => true]),
                    self::qr(37, 14, 26, 'belakang'),
                    self::teks('fperusahaan', 'Perusahaan', 10, 72, 80, 11, '#e7c987', ['font' => 'playfair-display', 'sisi' => 'belakang', 'rata' => 'center', 'sumber' => 'perusahaan', 'kontak' => 'ORG']),
                ],
            ],
            'potret' => [
                'nama' => 'Contoh Potret', 'keterangan' => 'kartu berdiri, barcode diunggah pemohon', 'lebar_mm' => 55, 'tinggi_mm' => 90,
                'fields' => [
                    self::teks('fperusahaan', 'Perusahaan', 8, 14, 84, 10, '#ffffff', ['font' => 'montserrat', 'tebal' => true, 'rata' => 'center', 'sumber' => 'perusahaan', 'kontak' => 'ORG']),
                    self::teks('fnama', 'Nama', 8, 41, 84, 13, '#7a1f2b', ['font' => 'montserrat', 'tebal' => true, 'rata' => 'center', 'sumber' => 'nama', 'kontak' => 'FN', 'wajib' => true]),
                    self::teks('fjabatan', 'Jabatan', 8, 49, 84, 8.5, '#4b5563', ['font' => 'montserrat', 'rata' => 'center', 'kontak' => 'TITLE', 'wajib' => true]),
                    self::teks('ftelepon', 'Telepon', 8, 72, 84, 8, '#1f2937', ['font' => 'montserrat', 'rata' => 'center', 'sumber' => 'telepon', 'kontak' => 'TEL']),
                    self::teks('femail', 'Email', 8, 78, 84, 8, '#1f2937', ['font' => 'montserrat', 'rata' => 'center', 'sumber' => 'email', 'kontak' => 'EMAIL', 'wajib' => true]),
                    ['id' => 'fbarcode', 'label' => 'Barcode', 'jenis' => 'gambar', 'sisi' => 'belakang', 'wajib' => false, 'x' => 25, 'y' => 34, 'w' => 50],
                ],
            ],
        ];
    }

    public static function gambar(string $kunci, string $kolom): string
    {
        abort_unless(isset(self::semua()[$kunci], KN_Draf::GAMBAR[$kolom]), 404);

        return resource_path("KN_contoh/{$kunci}_{$kolom}.png");
    }

    private static function teks(string $id, string $label, float $x, float $y, float $w, float $ukuran, string $warna, array $lain = []): array
    {
        return $lain + ['id' => $id, 'label' => $label, 'jenis' => 'teks', 'sisi' => 'depan', 'wajib' => false, 'x' => $x, 'y' => $y, 'w' => $w,
            'font' => 'helvetica', 'ukuran' => $ukuran, 'warna' => $warna, 'tebal' => false, 'rata' => 'left', 'sumber' => '', 'kontak' => ''];
    }

    private static function qr(float $x, float $y, float $w, string $sisi = 'depan'): array
    {
        return ['id' => 'fqr', 'label' => 'QR kontak', 'jenis' => 'qr', 'sisi' => $sisi, 'x' => $x, 'y' => $y, 'w' => $w];
    }
}
