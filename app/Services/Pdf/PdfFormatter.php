<?php

namespace App\Services\Pdf;

use App\Support\Terbilang;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Str;

final class PdfFormatter
{
    /** @var array<int, string> */
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function money(int|float|string|null $value, bool $withCurrency = true): string
    {
        $formatted = number_format((float) $value, 0, ',', '.');

        return $withCurrency ? 'Rp '.$formatted : $formatted;
    }

    public static function date(DateTimeInterface|string|null $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $date = is_string($date) ? Carbon::parse($date) : $date;

        return $date->format('j').' '.self::MONTHS[(int) $date->format('n')].' '.$date->format('Y');
    }

    public static function terbilang(int|float|string $value): string
    {
        return '#'.mb_strtoupper(Terbilang::make($value), 'UTF-8').'#';
    }

    public static function safeFilename(string $prefix, string $documentNumber): string
    {
        $name = Str::ascii($prefix.'-'.$documentNumber);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?? 'document';
        $name = trim($name, '-_.');

        return ($name !== '' ? $name : 'document').'.pdf';
    }

    /**
     * @return array<int, string>
     */
    public static function lines(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $value) ?: []),
            static fn (string $line): bool => $line !== '' && ! self::isPlaceholder($line),
        ));
    }

    public static function value(mixed $value, string $fallback = '-'): string
    {
        $value = trim((string) $value);

        return $value === '' || self::isPlaceholder($value) ? $fallback : $value;
    }

    public static function isPlaceholder(?string $value): bool
    {
        return $value !== null && str_starts_with(trim($value), '[ISI:');
    }
}
