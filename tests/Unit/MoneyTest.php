<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function toCentsCases(): array
    {
        return [
            'string dua desimal' => ['100.10', 10010],
            'string satu desimal' => ['100.1', 10010],
            'string bulat' => ['100', 10000],
            'nol' => ['0.00', 0],
            'negatif' => ['-5.25', -525],
            'int' => [7, 700],
            'float float-trap 0.1+0.2' => [0.1 + 0.2, 30],
            'float 33.33' => [33.33, 3333],
            'hasil SUM sqlite' => [99.99000000000001, 9999],
            'null' => [null, 0],
            'kosong' => ['', 0],
            'besar' => ['1234567890.12', 123456789012],
            'pembulatan naik' => ['10.005', 1001],
            'pembulatan turun' => ['10.004', 1000],
        ];
    }

    #[DataProvider('toCentsCases')]
    public function test_to_cents(string|int|float|null $input, int $expected): void
    {
        $this->assertSame($expected, Money::toCents($input));
    }

    public function test_invalid_text_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toCents('10,5');
    }

    public function test_from_cents(): void
    {
        $this->assertSame('100.10', Money::fromCents(10010));
        $this->assertSame('0.05', Money::fromCents(5));
        $this->assertSame('0.00', Money::fromCents(0));
        $this->assertSame('-5.25', Money::fromCents(-525));
        $this->assertSame('1234567890.12', Money::fromCents(123456789012));
    }

    public function test_round_trip_is_lossless_for_two_decimals(): void
    {
        foreach (['0.01', '0.10', '99.99', '1000000.00', '33.33', '0.30'] as $value) {
            $this->assertSame($value, Money::fromCents(Money::toCents($value)));
        }
    }

    public function test_three_times_33_33_is_exactly_99_99(): void
    {
        $this->assertSame('99.99', Money::fromCents(3 * Money::toCents('33.33')));
    }

    public function test_rupiah_format(): void
    {
        $this->assertSame('Rp 1.234.567', Money::rupiah(123456700));
        $this->assertSame('Rp 1.234.567,50', Money::rupiah(123456750));
        $this->assertSame('Rp 0', Money::rupiah(0));
    }

    public function test_mul_div_rounds_half_up(): void
    {
        $this->assertSame(33, Money::mulDiv(100, 1, 3));
        $this->assertSame(67, Money::mulDiv(100, 2, 3));
        $this->assertSame(1, Money::mulDiv(1, 1, 2)); // 0.5 naik
        $this->assertSame(0, Money::mulDiv(5, 5, 0));
    }
}
