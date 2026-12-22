<?php

return [
    // Pengingat bulanan per template. Butuh tabel dari database/sql/2026_12_21_memo_template_reminders.sql.
    'reminder' => (bool) env('MEMO_REMINDER_ENABLED', true),

    // Salinan (BCC) setiap email pengingat. Diisi di .env server, jangan di sini (repo publik).
    'reminder_bcc' => env('MEMO_REMINDER_BCC', ''),

    // Pengirim email bersama milik cron (hanya ada di server Local).
    'email_helper' => env('MEMO_EMAIL_HELPER', '/var/www/html/cron_email/email_helper.php'),
];
