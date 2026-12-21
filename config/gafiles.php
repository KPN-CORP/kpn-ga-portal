<?php

return [
    // Token bearer yang dipakai agent di Local Server KPN (isi di .env: GAFILES_AGENT_TOKEN)
    'agent_token' => env('GAFILES_AGENT_TOKEN'),

    // Opsional: batasi IP publik KPN yang boleh memanggil API agent (pisahkan koma)
    'agent_allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('GAFILES_AGENT_IPS', ''))))),

    // Request pengambilan file dari Local
    'lease_seconds' => (int) env('GAFILES_LEASE_SECONDS', 120),
    'max_attempts'  => (int) env('GAFILES_MAX_ATTEMPTS', 5),

    // --- Pengaman kehilangan data ---------------------------------------------------
    // Cloud hanya boleh menghapus bila file Local di-hash ULANG oleh agent dalam N jam terakhir
    'verify_max_age_hours' => (int) env('GAFILES_VERIFY_MAX_AGE_HOURS', 48),
    // Seberapa sering agent memeriksa ulang file yang masih ada di Cloud (jam) / yang hanya ada di Local (hari)
    'recheck_cloud_hours'  => (int) env('GAFILES_RECHECK_CLOUD_HOURS', 24),
    'audit_days'           => (int) env('GAFILES_AUDIT_DAYS', 7),
    // Saklar darurat: true = SEMUA penghapusan Cloud ditolak (pakai saat restore / maintenance server Local)
    'cleanup_paused'       => (bool) env('GAFILES_CLEANUP_PAUSED', false),

    // --- Peringatan (gafiles:health) --------------------------------------------------
    'heartbeat_max_minutes'  => (int) env('GAFILES_HEARTBEAT_MAX_MINUTES', 15),
    'alert_mail'             => env('GAFILES_ALERT_MAIL'),           // pisahkan koma; kosong = hanya log
    'alert_cooldown_minutes' => (int) env('GAFILES_ALERT_COOLDOWN_MINUTES', 360),

    // --- Cakupan pencadangan ----------------------------------------------------------
    // Nama folder yang TIDAK ikut dicadangkan oleh gafiles:backfill-all / discover (berlaku di folder mana pun,
    // mis. 'temp/' juga mengecualikan 'messenger/temp/'). File sementara tidak perlu dicadangkan.
    // 'ocr/' = salinan sementara foto OCR; foto finalnya tersimpan (dan dicadangkan) di log BBM / perjalanan.
    'discover_exclude' => ['temp/', 'livewire-tmp/', 'ocr/'],

    // Awalan path (format "disk/path", relatif terhadap storage/app) yang BOLEH dihapus dari Cloud lewat menu Kompres.
    // Semua modul sudah mengambil file dari Local secara otomatis (FileCacheService::respond() / pastikanAda()).
    // Modul BARU yang membaca file langsung dari disk wajib memanggil pastikanAda() dulu, kalau tidak filenya 404.
    'cloud_delete_prefixes' => array_values(array_filter(array_map('trim', explode(',', (string) env('GAFILES_CLOUD_DELETE_PREFIXES', 'public/,private/'))))),
];
