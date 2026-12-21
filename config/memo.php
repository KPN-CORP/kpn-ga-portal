<?php

return [
    // Pengingat memo pribadi. Butuh tabel dari database/sql/2026_12_21_memo_reminders.sql.
    'reminder' => (bool) env('MEMO_REMINDER_ENABLED', true),

    // Pengirim email bersama milik cron (hanya ada di server Local).
    'email_helper' => env('MEMO_EMAIL_HELPER', '/var/www/html/cron_email/email_helper.php'),
];
