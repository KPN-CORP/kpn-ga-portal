<?php

namespace App\Support\Memos;

/**
 * Teks bebas memo (pembuka, instruksi, penutup) -> HTML aman.
 *
 * Format ringan yang bisa diketik user di textarea:
 *   **tebal**      -> <strong>
 *   *miring*       -> <em>
 *   {total}        -> total tagihan, mis. 1.925.285,41
 *   {terbilang}    -> total dalam huruf, mis. Satu Juta ... Rupiah
 * Baris baru tetap jadi baris baru. Versi JS-nya ada di renderMemoText() pada create.blade.php.
 */
class MemoText
{
    public static function render(?string $text, $total = null): string
    {
        $text = (string) $text;
        if (trim($text) === '') {
            return '';
        }

        $html = e(str_replace("\r", '', $text));

        $total = (float) ($total ?? 0);
        $html = str_replace(
            ['{total}', '{terbilang}'],
            [rupiah($total), e(self::terbilangJudul($total))],
            $html
        );

        $html = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $html);
        $html = preg_replace('/(?<![*\w])\*(?!\s)([^*\n]+?)(?<!\s)\*(?![*\w])/u', '<em>$1</em>', $html);

        return nl2br($html, false);
    }

    /** "satu juta rupiah" -> "Satu Juta Rupiah" (gaya penulisan di memo). */
    public static function terbilangJudul(float $total): string
    {
        return ucwords(trim(terbilang($total)));
    }
}
