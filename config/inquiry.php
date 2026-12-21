<?php

return [
    // Minimum waktu (detik) dari form dirender hingga disubmit
    'min_submit_seconds' => 3,

    // Rate limiting per alamat IP
    'rate_limit_max_attempts' => 5,
    'rate_limit_decay_minutes' => 10,

    // Email penerima notifikasi inquiry bersih (fallback ke Setting::first()?->company_email)
    'notify_email' => env('INQUIRY_NOTIFY_EMAIL'),

    // Keyword promosi/spam
    'suspicious_keywords' => [
        'judi',
        'slot',
        'gacor',
        'togel',
        'casino',
        'poker',
        'sbobet',
        'maxwin',
        'kripto',
        'crypto',
        'bitcoin',
        'forex',
        'binary option',
        'jasa seo',
        'seo service',
        'backlink',
        'guest post',
        'link building',
        'pinjol',
        'obat kuat',
        'viagra',
    ],

    // Daftar domain email sementara (disposable email)
    'disposable_domains' => [
        'mailinator.com',
        'tempmail.com',
        'temp-mail.org',
        'temp-mail.com',
        '10minutemail.com',
        'guerrillamail.com',
        'yopmail.com',
        'trashmail.com',
        'getnada.com',
        'dispostable.com',
        'maildrop.cc',
        'fakeinbox.com',
    ]
];