<?php

return [

    /*
    | API key hanya dibaca dari .env di server. Halaman admin menampilkan
    | "sudah diisi" atau "belum", tidak pernah isinya.
    */
    'keys' => [
        'openai' => env('OPENAI_API_KEY'),
        'anthropic' => env('ANTHROPIC_API_KEY'),
        'gemini' => env('GEMINI_API_KEY'),
    ],

    'urls' => [
        'openai' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'anthropic' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
        'gemini' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    ],

    // Batas hari untuk laporan dan peringatan biaya.
    'report_timezone' => env('AI_REPORT_TIMEZONE', 'Asia/Jakarta'),

    'conversation' => [
        // D-06: dihitung per detik, paling lama 15 menit per percakapan.
        'max_seconds' => 900,
        'min_seconds' => 60,

        // Klien mengirim tanda hidup tiap 10 detik.
        'lost_after_seconds' => 45,

        // Sambungan yang gagal tidak memotong kuota jika dilaporkan secepat ini, paling banyak sekian kali sehari.
        'failure_window_seconds' => 40,
        'free_failures_per_day' => 5,

        // Di bawah ini evaluasi tidak memberi skor.
        'min_speech_seconds' => 30,

        // Usulan D-07.
        'transcript_months' => 12,

        // Naikkan jika penjelasan persetujuan berubah, supaya pengguna ditanya lagi.
        'consent_version' => '2026-12',
    ],

];
