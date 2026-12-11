<?php

namespace App\Support;

class InvoiceCalculator
{
    /**
     * Hitung invoice dengan rupiah bulat. PPh menjadi pengurang total.
     * Bila array memuat subtotal_jasa, PPh hanya dikenakan atas bagian jasa setelah diskon.
     *
     * @param  array<string, mixed>|int  $subtotalOrInput
     * @return array{subtotal:int,discount:int,diskon_persen:float|int|null,base:int,ppn:int,pph:int,total:int}
     */
    public static function calculate(
        array|int $subtotalOrInput,
        float|int|string|null $diskonPersen = null,
        int|float|string|null $discount = null,
        bool $kenaPpn = false,
        float|int|string|null $ppnPersen = null,
        bool $kenaPph = false,
        float|int|string|null $pphPersen = null,
    ): array {
        $subtotalJasa = null;

        if (is_array($subtotalOrInput)) {
            $input = $subtotalOrInput;
            $subtotal = self::toInteger($input['subtotal'] ?? 0);
            $diskonPersen = $input['diskon_persen'] ?? null;
            $discount = $input['discount'] ?? $input['diskon'] ?? null;
            $kenaPpn = self::toBoolean($input['kena_ppn'] ?? false);
            $ppnPersen = $input['ppn_persen'] ?? null;
            $kenaPph = self::toBoolean($input['kena_pph'] ?? false);
            $pphPersen = $input['pph_persen'] ?? null;
            $subtotalJasa = isset($input['subtotal_jasa']) ? self::toInteger($input['subtotal_jasa']) : null;
        } else {
            $subtotal = self::toInteger($subtotalOrInput);
        }

        $diskon = $diskonPersen !== null
            ? self::percentageAmount($subtotal, $diskonPersen)
            : self::toInteger($discount ?? 0);
        $diskon = min(max($diskon, 0), $subtotal);
        $base = $subtotal - $diskon;
        $ppn = $kenaPpn ? self::percentageAmount($base, $ppnPersen ?? 0) : 0;
        $dasarPph = $subtotalJasa === null
            ? $base
            : ($subtotal > 0 ? intdiv(($base * min($subtotalJasa, $subtotal)) + intdiv($subtotal, 2), $subtotal) : 0);
        $pph = $kenaPph ? self::percentageAmount($dasarPph, $pphPersen ?? 0) : 0;

        return [
            'subtotal' => $subtotal,
            'discount' => $diskon,
            'diskon_persen' => $diskonPersen !== null ? self::toPercentage($diskonPersen) : null,
            'base' => $base,
            'ppn' => $ppn,
            'pph' => $pph,
            'total' => max(0, $base + $ppn - $pph),
        ];
    }

    private static function percentageAmount(int $amount, float|int|string $percentage): int
    {
        $basisPoints = self::toBasisPoints($percentage);

        return intdiv(($amount * $basisPoints) + 5000, 10000);
    }

    private static function toBasisPoints(float|int|string $value): int
    {
        $normalized = trim((string) $value);
        $normalized = preg_replace('/[^0-9.]/', '', $normalized) ?: '0';
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');
        $fraction = str_pad(substr($fraction, 0, 2), 2, '0');

        return min(10_000, ((int) $whole * 100) + (int) $fraction);
    }

    private static function toPercentage(float|int|string $value): float|int
    {
        $basisPoints = self::toBasisPoints($value);
        $normalized = number_format($basisPoints / 100, 2, '.', '');

        return str_contains($normalized, '.') ? (float) $normalized : (int) $normalized;
    }

    private static function toInteger(float|int|string $value): int
    {
        if (is_int($value)) {
            return max(0, $value);
        }

        $normalized = trim((string) $value);
        $normalized = preg_replace('/[^0-9.]/', '', $normalized) ?: '0';
        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '');

        return max(0, (int) $whole + ((int) substr(str_pad($fraction, 1, '0'), 0, 1) >= 5 ? 1 : 0));
    }

    private static function toBoolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
