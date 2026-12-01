<?php

namespace App\Support;

class Terbilang
{
    private const WORDS = [
        'nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
        'sepuluh', 'sebelas',
    ];

    public static function make(int|float|string $value): string
    {
        $number = (int) round((float) $value);

        if ($number === 0) {
            return 'Nol rupiah';
        }

        if ($number < 0) {
            return 'Minus '.self::make(abs($number));
        }

        return ucfirst(trim(self::spell($number))).' rupiah';
    }

    public static function convert(int|float|string $value): string
    {
        return self::make($value);
    }

    public function __invoke(int|float|string $value): string
    {
        return self::make($value);
    }

    private static function spell(int $number): string
    {
        if ($number < 12) {
            return self::WORDS[$number];
        }

        if ($number < 20) {
            if ($number === 10) {
                return 'sepuluh';
            }

            if ($number === 11) {
                return 'sebelas';
            }

            return self::spell($number - 10).' belas';
        }

        if ($number < 100) {
            $remainder = $number % 10;

            return self::spell(intdiv($number, 10)).' puluh'.($remainder > 0 ? ' '.self::spell($remainder) : '');
        }

        if ($number < 200) {
            return 'seratus'.($number > 100 ? ' '.self::spell($number - 100) : '');
        }

        if ($number < 1000) {
            $remainder = $number % 100;

            return self::spell(intdiv($number, 100)).' ratus'.($remainder > 0 ? ' '.self::spell($remainder) : '');
        }

        if ($number < 2000) {
            return 'seribu'.($number > 1000 ? ' '.self::spell($number - 1000) : '');
        }

        if ($number < 1_000_000) {
            $remainder = $number % 1000;

            return self::spell(intdiv($number, 1000)).' ribu'.($remainder > 0 ? ' '.self::spell($remainder) : '');
        }

        if ($number < 1_000_000_000) {
            $remainder = $number % 1_000_000;

            return self::spell(intdiv($number, 1_000_000)).' juta'.($remainder > 0 ? ' '.self::spell($remainder) : '');
        }

        if ($number < 1_000_000_000_000) {
            $remainder = $number % 1_000_000_000;

            return self::spell(intdiv($number, 1_000_000_000)).' miliar'.($remainder > 0 ? ' '.self::spell($remainder) : '');
        }

        $remainder = $number % 1_000_000_000_000;

        return self::spell(intdiv($number, 1_000_000_000_000)).' triliun'.($remainder > 0 ? ' '.self::spell($remainder) : '');
    }
}
