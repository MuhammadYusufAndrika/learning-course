<?php

return [

    'access_token_minutes' => 30,
    'refresh_token_days' => 60,

    // Toleransi untuk respons refresh yang hilang di jaringan.
    'refresh_grace_seconds' => 30,

    'two_factor_challenge_minutes' => 5,
    'two_factor_max_attempts' => 5,

    // Jika menyala, area admin tertutup bagi admin yang belum mengaktifkan autentikasi dua langkah.
    'admin_requires_two_factor' => (bool) env('ADMIN_REQUIRE_2FA', false),

    'account_purge_days' => 14,

    // Selama kosong, persetujuan tidak diminta karena dokumennya belum terbit.
    'terms_version' => env('TERMS_VERSION') ?: null,
    'privacy_version' => env('PRIVACY_VERSION') ?: null,
    'terms_url' => env('TERMS_URL') ?: null,
    'privacy_url' => env('PRIVACY_URL') ?: null,

];
