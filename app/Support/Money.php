<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Hitung uang dalam sen (bilangan bulat) agar tidak terkena galat float.
 * Kolom uang di database bertipe decimal(15,2); nilainya dibaca sebagai string
 * atau float lalu diubah ke sen, dihitung sebagai int, dan ditulis kembali sebagai string.
 */
final class Money
{
    /**
     * @param  string|int|float|null  $value  Rupiah dengan paling banyak 2 desimal
     */
    public static function toCents(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return $value * 100;
        }

        if (is_float($value)) {
            // Hasil SUM() di SQLite berupa float; 2 desimal diselamatkan dengan round().
            return (int) round($value * 100);
        }

        $value = trim($value);
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?\d*$/', $value, $m)) {
            throw new InvalidArgumentException("Nilai uang tidak valid: {$value}");
        }

        // Digit setelah desimal kedua (mis. '10.005') dibulatkan setengah naik.
        $cents = ((int) $m[2]) * 100 + (int) str_pad($m[3] ?? '0', 2, '0');
        if (str_contains($value, '.')) {
            $fraction = explode('.', $value)[1];
            if (strlen($fraction) > 2 && (int) $fraction[2] >= 5) {
                $cents++;
            }
        }

        return $m[1] === '-' ? -$cents : $cents;
    }

    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs = abs($cents);

        return sprintf('%s%d.%02d', $sign, intdiv($abs, 100), $abs % 100);
    }

    /** Untuk pesan ke pengguna: "Rp 1.234.567" atau "Rp 1.234.567,50". */
    public static function rupiah(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs = abs($cents);
        $text = $sign.'Rp '.number_format(intdiv($abs, 100), 0, ',', '.');

        return $abs % 100 === 0 ? $text : $text.sprintf(',%02d', $abs % 100);
    }

    /** Pembulatan setengah naik untuk (a * b) / c dengan seluruh nilai berupa int. */
    public static function mulDiv(int $a, int $b, int $c): int
    {
        if ($c === 0) {
            return 0;
        }

        return intdiv(2 * $a * $b + $c, 2 * $c);
    }
}
