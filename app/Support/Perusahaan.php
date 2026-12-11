<?php

namespace App\Support;

use App\Services\Pdf\PdfFormatter;

/** Membaca data perusahaan dari config/perusahaan.php untuk halaman web. */
class Perusahaan
{
    /** Null bila belum diisi, agar barisnya bisa disembunyikan. */
    public static function isi(string $kunci): ?string
    {
        $nilai = trim((string) config('perusahaan.'.$kunci));

        return $nilai === '' || PdfFormatter::isPlaceholder($nilai) ? null : $nilai;
    }

    public static function urlTelepon(): ?string
    {
        $telepon = self::isi('telepon');

        return $telepon === null ? null : 'tel:'.preg_replace('/[^0-9+]/', '', $telepon);
    }

    public static function urlWhatsApp(): ?string
    {
        return WhatsApp::urlPerusahaan('Halo '.self::isi('nama').', saya ingin bertanya.');
    }

    /** Peta mengikuti "peta" bila diisi, selain itu mengikuti alamat. */
    public static function urlPeta(): ?string
    {
        $lokasi = self::isi('peta') ?? self::isi('alamat');

        return $lokasi === null ? null : 'https://www.google.com/maps?q='.rawurlencode($lokasi).'&output=embed';
    }
}
