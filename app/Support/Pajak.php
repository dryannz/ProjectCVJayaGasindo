<?php

namespace App\Support;

/**
 * Default tarif pajak dokumen. Angkanya diatur di config/perusahaan.php.
 */
class Pajak
{
    public static function ppnPersen(): float
    {
        return (float) config('perusahaan.pajak.ppn_persen');
    }

    public static function pphPersen(): float
    {
        return (float) config('perusahaan.pajak.pph_persen');
    }

    /**
     * Persen PPN dokumen tersimpan (penawaran atau PO), yang hanya menyimpan nilai rupiahnya.
     * Dokumen baru atau belum berharga memakai tarif default.
     */
    public static function ppnPersenDari(int|float|string|null $subtotal, int|float|string|null $diskon, int|float|string|null $ppn): float
    {
        $dasar = (float) $subtotal - (float) $diskon;

        return $dasar > 0 ? round((float) $ppn / $dasar * 100, 2) : self::ppnPersen();
    }
}
