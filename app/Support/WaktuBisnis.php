<?php

namespace App\Support;

use App\Services\Dashboard\DashboardPeriod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Timestamp disimpan dalam zona app.timezone (UTC), sedangkan tanggal dan jam yang
 * dilihat atau diisi petugas mengikuti zona waktu bisnis (perusahaan.zona_waktu).
 */
class WaktuBisnis
{
    public static function sekarang(): CarbonImmutable
    {
        return CarbonImmutable::now(DashboardPeriod::zonaWaktu());
    }

    /** Tanggal hari ini menurut zona bisnis, sebanding dengan kolom bercast date. */
    public static function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::sekarang()->toDateString());
    }

    /** Timestamp tersimpan dalam zona bisnis, untuk ditampilkan. */
    public static function lokal(CarbonInterface $waktu): CarbonImmutable
    {
        return CarbonImmutable::instance($waktu)->setTimezone(DashboardPeriod::zonaWaktu());
    }

    /** Awal tanggal bisnis sebagai instan dalam zona penyimpanan, untuk menyaring kolom timestamp. */
    public static function awalHari(string $tanggal): CarbonImmutable
    {
        return CarbonImmutable::parse($tanggal, DashboardPeriod::zonaWaktu())
            ->startOfDay()
            ->setTimezone((string) config('app.timezone'));
    }
}
