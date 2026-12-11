<?php

namespace App\Services\Dashboard;

/**
 * Format angka rupiah untuk tampilan dashboard, tanpa aritmetika float.
 */
final class DashboardFormat
{
    public static function rupiah(int $nilai): string
    {
        return 'Rp '.number_format($nilai, 0, ',', '.');
    }

    /**
     * Bentuk pendek untuk label grafik, misalnya "Rp 1,2 jt". Nilai lengkap tetap ditampilkan di tabel.
     */
    public static function rupiahSingkat(int $nilai): string
    {
        $satuan = [
            1_000_000_000_000 => 'T',
            1_000_000_000 => 'M',
            1_000_000 => 'jt',
            1_000 => 'rb',
        ];

        $tanda = $nilai < 0 ? '-' : '';
        $mutlak = abs($nilai);

        foreach ($satuan as $pembagi => $akhiran) {
            if ($mutlak >= $pembagi) {
                $persepuluhan = intdiv($mutlak * 10 + intdiv($pembagi, 2), $pembagi);
                $desimal = $persepuluhan % 10;
                $angka = number_format(intdiv($persepuluhan, 10), 0, ',', '.').($desimal > 0 ? ','.$desimal : '');

                return "{$tanda}Rp {$angka} {$akhiran}";
            }
        }

        return $tanda.self::rupiah($mutlak);
    }
}
