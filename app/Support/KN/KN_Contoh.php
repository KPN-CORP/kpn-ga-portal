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
}
