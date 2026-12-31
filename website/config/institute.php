<?php

/*
 * Fakta tentang Blickpunkt Institute (BPI), pemilik situs ini. Sumbernya https://bpi-kurs.com.
 * Harga tidak tersambung otomatis: saat harga di sana berubah, ubah juga di sini beserta `checked_on`.
 */

$weekly = fn (string $format, int $sessions, float $months, int $price): array => [
    'format' => $format,
    'sessions_per_week' => $sessions,
    'months' => $months,
    'price' => $price,
];

$level = fn (string $code, int $group, int $fastGroup, int $private, int $fastPrivate): array => [
    'code' => $code,
    'hours' => 90,
    'session_hours' => 3,
    'offers' => [
        $weekly('group', 3, 2.5, $group),
        $weekly('group', 5, 1.5, $fastGroup),
        $weekly('private', 3, 2.5, $private),
        $weekly('private', 5, 1.5, $fastPrivate),
    ],
];

$extra = fn (string $code, int $group, int $private): array => [
    'code' => $code,
    'hours' => null,
    'session_hours' => 2,
    'offers' => [
        $weekly('group', 3, 2.5, $group),
        $weekly('private', 3, 2.5, $private),
    ],
];

return [

    'checked_on' => '2026-12-31',

    // Dibagikan ke semua halaman, jadi hanya berisi kontak yang memang untuk umum.
    'contact' => [
        'website' => 'https://bpi-kurs.com',
        'registration_status' => 'https://bpi-kurs.com/cari-pendaftaran',
        'phone' => '+62 812 4456 8259',
        'email' => 'blickpunktinstitute@gmail.com',
        // Dipastikan pemilik. Beranda bpi-kurs.com masih menulis Blok N16, 90221.
        'address' => 'BTN Minasa Upa Blok N15 No. 14, Rappocini, Makassar, Sulawesi Selatan 90222',
        'instagram' => 'https://www.instagram.com/bpi_kurs/',
        'facebook' => 'https://www.facebook.com/bpikurs/',
    ],

    // Harga dalam rupiah per orang.
    'classes' => [
        $level('A1', 2_750_000, 2_950_000, 4_050_000, 4_475_000),
        $level('A2', 3_000_000, 3_250_000, 4_825_000, 5_050_000),
        $level('B1', 3_500_000, 3_950_000, 5_750_000, 5_975_000),
        $level('B2', 4_275_000, 4_750_000, 6_050_000, 6_350_000),
        $extra('exam', 2_575_000, 4_050_000),
        $extra('grammar', 2_250_000, 3_050_000),
    ],

    // Gaji bulanan minimal dalam euro, sebelum dan sesudah sertifikat B2.
    'nursing' => [
        'assistant_salary' => 2_300,
        'nurse_salary' => 3_200,
        'leave_days' => 24,
    ],

];
