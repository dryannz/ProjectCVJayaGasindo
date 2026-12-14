<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Services\Pdf\PdfFormatter;

/** Membaca data perusahaan untuk halaman web; nomor WhatsApp mengikuti pengaturan admin. */
class Perusahaan
{
    /** Null bila belum diisi, agar barisnya bisa disembunyikan. */
    public static function isi(string $kunci): ?string
    {
        $nilai = trim((string) ($kunci === Pengaturan::WHATSAPP ? Pengaturan::nilai($kunci) : config('perusahaan.'.$kunci)));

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
