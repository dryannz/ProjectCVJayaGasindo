<?php

namespace App\Support;

use App\Models\BarangJasa;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Data tag SEO halaman publik. Alamat absolutnya selalu memakai APP_URL. */
class Seo
{
    private const PANJANG_DESKRIPSI = 155;

    private const HARI = [
        'senin' => 'Mo', 'selasa' => 'Tu', 'rabu' => 'We', 'kamis' => 'Th',
        'jumat' => 'Fr', "jum'at" => 'Fr', 'sabtu' => 'Sa', 'minggu' => 'Su',
    ];

    public static function url(string $jalur = ''): string
    {
        $jalur = trim($jalur, '/');

        return rtrim((string) config('app.url'), '/').($jalur === '' ? '' : '/'.$jalur);
    }

    public static function rute(string $nama, mixed $parameter = []): string
    {
        // APP_URL sudah memuat subfolder bila ada, jadi jangan diulang dari path route.
        return self::url(Str::after(route($nama, $parameter, false), request()->getBaseUrl()));
    }

    /** Satu baris, maksimal 155 karakter, dipotong di batas kata. */
    public static function deskripsi(?string $teks): string
    {
        $teks = Str::squish((string) $teks) ?: config('perusahaan.nama').' adalah general supplier dan mitra instalasi gas industri serta media terpercaya.';

        if (mb_strlen($teks) <= self::PANJANG_DESKRIPSI) {
            return $teks;
        }

        $batas = self::PANJANG_DESKRIPSI - 3;
        // Ambil satu karakter lebih, lalu buang kata terakhir yang terpotong.
        $potong = preg_replace('/\s+\S*$/u', '', mb_substr($teks, 0, $batas + 1));

        return rtrim(mb_substr($potong, 0, $batas), ' ,.;:-').'...';
    }

    public static function logo(): ?string
    {
        $jalur = ltrim((string) config('perusahaan.logo'), '/\\');

        return $jalur !== '' && is_file(public_path($jalur)) ? self::url($jalur) : null;
    }

    public static function gambarProduk(BarangJasa $produk): ?string
    {
        return $produk->gambar ? Storage::disk('public')->url($produk->gambar) : null;
    }

    /**
     * Data perusahaan untuk JSON-LD; hanya kolom yang terisi.
     *
     * @return array<string, string>
     */
    public static function organisasi(): array
    {
        $alamat = Perusahaan::isi('alamat');

        return array_filter([
            '@context' => 'https://schema.org',
            // LocalBusiness mewajibkan alamat; jam buka juga hanya berlaku untuknya.
            '@type' => $alamat === null ? 'Organization' : 'LocalBusiness',
            'name' => Perusahaan::isi('nama'),
            'url' => self::url(),
            'logo' => self::logo(),
            'image' => self::logo(),
            'telephone' => Perusahaan::isi('telepon'),
            'address' => $alamat,
            'openingHours' => $alamat === null ? null : self::jamBuka(Perusahaan::isi('jam_operasional')),
        ]);
    }

    /**
     * Harga hanya dicantumkan bila memang tampil di halaman (mode harga tetap).
     *
     * @return array<string, mixed>
     */
    public static function produk(BarangJasa $produk): array
    {
        $url = self::rute('katalog.produk', ['barangJasa' => $produk]);
        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $produk->nama_barang,
            'description' => Str::squish((string) $produk->deskripsi) ?: $produk->nama_barang.' dari '.config('perusahaan.nama').'.',
            'image' => self::gambarProduk($produk),
            'category' => $produk->kategori?->nama,
            'url' => $url,
        ]);

        if ($produk->harga_tampil !== null) {
            $data['offers'] = array_filter([
                '@type' => 'Offer',
                'price' => number_format((float) $produk->price, 0, '.', ''),
                'priceCurrency' => 'IDR',
                'availability' => $produk->label_ketersediaan === null
                    ? null
                    : 'https://schema.org/'.($produk->isTersedia() ? 'InStock' : 'OutOfStock'),
            ]);
        }

        return $data;
    }

    /**
     * JSON aman untuk disisipkan di dalam tag script.
     *
     * @param  array<string, mixed>  $data
     */
    public static function json(array $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    /** "Senin - Sabtu, 08.00 - 17.00 WIB" menjadi "Mo-Sa 08:00-17:00"; bentuk lain tidak ditebak. */
    private static function jamBuka(?string $teks): ?string
    {
        $pola = "/^\s*([a-z']+)\s*-\s*([a-z']+)\s*,\s*(\d{1,2})[.:](\d{2})\s*-\s*(\d{1,2})[.:](\d{2})(?:\s*(?:WIB|WITA|WIT))?\s*$/i";

        if (! preg_match($pola, (string) $teks, $bagian)) {
            return null;
        }

        [, $dari, $sampai, $jamBuka, $menitBuka, $jamTutup, $menitTutup] = $bagian;
        $dari = self::HARI[strtolower($dari)] ?? null;
        $sampai = self::HARI[strtolower($sampai)] ?? null;

        if ($dari === null || $sampai === null) {
            return null;
        }

        return sprintf('%s-%s %02d:%s-%02d:%s', $dari, $sampai, $jamBuka, $menitBuka, $jamTutup, $menitTutup);
    }
}
