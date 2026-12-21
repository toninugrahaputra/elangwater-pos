<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduhan CSV yang di-stream baris demi baris: UTF-8 dengan BOM (agar Excel membaca
 * huruf Indonesia dengan benar), pemisah koma, dan tanpa memuat seluruh data ke memori.
 */
class CsvExport
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<scalar|null>>  $rows  sebaiknya generator atau LazyCollection
     */
    public static function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            self::put($out, $headers);

            $count = 0;
            foreach ($rows as $row) {
                self::put($out, $row);
                if (++$count % 500 === 0) {
                    flush();
                }
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Teks isian pengguna (nama, catatan, referensi) dinetralkan agar sel yang diawali
     * =, +, -, @, tab, atau carriage return tidak dijalankan Excel sebagai rumus (CSV injection).
     * Hanya untuk teks; angka dan tanggal ditulis apa adanya.
     */
    public static function text(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }

    private static function put($handle, array $row): void
    {
        // Argumen escape dikosongkan: perilaku bawaan PHP untuk karakter escape sudah usang.
        fputcsv($handle, $row, ',', '"', '', "\r\n");
    }
}
