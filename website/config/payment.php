<?php

return [

    // Hanya Server Key yang dipakai, dan hanya di server. Client Key tidak dibutuhkan.
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        // Kosongkan. Hanya diisi untuk mencoba dengan server tiruan.
        'snap_url' => env('MIDTRANS_SNAP_URL'),
        'api_url' => env('MIDTRANS_API_URL'),
    ],

    'google' => [
        // Sama dengan `applicationId` di aplikasi Android.
        'package' => env('GOOGLE_PLAY_PACKAGE', 'com.germancourse.german_course'),
        // Jalur ke file JSON akun layanan. Simpan di luar folder `public` dan jangan masukkan ke Git.
        'service_account' => env('GOOGLE_PLAY_SERVICE_ACCOUNT'),
        // Harus sama dengan pengaturan push di Google Cloud Pub/Sub.
        'pubsub_audience' => env('GOOGLE_PLAY_PUBSUB_AUDIENCE'),
        'pubsub_account' => env('GOOGLE_PLAY_PUBSUB_ACCOUNT'),
        // Kosongkan. Hanya diisi untuk mencoba dengan server tiruan.
        'api_url' => env('GOOGLE_PLAY_API_URL'),
    ],

    // Batas waktu membayar satu tagihan. Midtrans menerima paling lama 7 hari.
    'checkout_hours' => 24,

];
