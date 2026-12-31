<?php

namespace App\Modules\Administration\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas CSV yang aman dibuka di Excel, ditulis baris demi baris. */
class CsvDownload
{
    /**
     * @param  list<string>  $heads
     * @param  iterable<array<array-key, string|int|float|null>>  $rows
     */
    public static function make(string $name, array $heads, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($heads, $rows): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                return;
            }

            // Tanda BOM membuat Excel membaca UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $heads, escape: '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), escape: '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** Nama pengguna yang diawali tanda rumus tidak boleh dijalankan oleh Excel. */
    private static function cell(string|int|float|null $value): string|int|float|null
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'$value" : $value;
    }
}
