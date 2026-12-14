<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Foto produk disimpan sebagai WebP berukuran wajar dengan nama yang mengikuti produknya. */
class FotoProduk
{
    /** Sisi terpanjang unggahan. Lebih besar dari ini bisa melewati memory_limit saat didekode. */
    public const SISI_MAKS_UNGGAH = 4624;

    private const SISI_MAKS_SIMPAN = 1200;

    private const KUALITAS = 80;

    private const FOLDER = 'produk';

    private const MEMORI_KONVERSI = '256M';

    /** Ubah unggahan menjadi isi berkas WebP: diperkecil, ditegakkan, transparansi dipertahankan. */
    public static function keWebp(UploadedFile $berkas, string $kolom = 'gambar'): string
    {
        self::longgarkanMemori();

        // Peringatan GD untuk berkas rusak diredam; hasil false ditangani sebagai galat validasi.
        $gambar = @imagecreatefromstring((string) $berkas->get());

        if ($gambar === false) {
            throw ValidationException::withMessages([
                $kolom => 'Gambar tidak bisa dibaca. Simpan ulang fotonya, lalu unggah lagi.',
            ]);
        }

        imagepalettetotruecolor($gambar);
        $gambar = self::tegakkan(self::perkecil($gambar), self::orientasi($berkas));
        imagesavealpha($gambar, true);

        ob_start();
        $berhasil = imagewebp($gambar, null, self::KUALITAS);
        $webp = (string) ob_get_clean();

        if (! $berhasil || $webp === '') {
            throw new RuntimeException('Konversi foto ke WebP gagal.');
        }

        return $webp;
    }

    /** Simpan ke disk publik tanpa menimpa berkas lain, lalu kembalikan path-nya. */
    public static function simpan(string $webp, string $namaBarang, string $idBarang, ?string $fotoLama = null, string $folder = self::FOLDER): string
    {
        $dasar = $folder.'/'.implode('-', array_filter([
            rtrim(Str::limit(Str::slug($namaBarang), 100, ''), '-'),
            Str::slug($idBarang),
        ]));
        $disk = Storage::disk('public');
        $path = "{$dasar}.webp";
        // Nama yang pernah dipakai baris ini masih ada di cache browser, jadi jangan diulang.
        $perluAkhiran = $fotoLama !== null && str_starts_with($fotoLama, $dasar);

        while ($perluAkhiran || $disk->exists($path)) {
            $path = $dasar.'-'.Str::lower(Str::random(6)).'.webp';
            $perluAkhiran = false;
        }

        if (! $disk->put($path, $webp)) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        return $path;
    }

    /** PNG sebesar SISI_MAKS_UNGGAH butuh sekitar 200 MB saat didekode, di atas bawaan 128 MB. */
    private static function longgarkanMemori(): void
    {
        $batas = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($batas > 0 && $batas < ini_parse_quantity(self::MEMORI_KONVERSI)) {
            ini_set('memory_limit', self::MEMORI_KONVERSI);
        }
    }

    private static function perkecil(GdImage $gambar): GdImage
    {
        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $skala = min(1, self::SISI_MAKS_SIMPAN / max($lebar, $tinggi));
        $hasil = imagecreatetruecolor(max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala)));

        imagealphablending($hasil, false);
        imagesavealpha($hasil, true);
        imagefill($hasil, 0, 0, imagecolorallocatealpha($hasil, 0, 0, 0, 127));

        // PNG RGB bisa menandai satu warna sebagai tembus pandang. Hanya salinan tanpa
        // interpolasi yang melewati warna itu, jadi terapkan dulu sebelum diperkecil.
        if (imagecolortransparent($gambar) >= 0) {
            $alpha = imagecreatetruecolor($lebar, $tinggi);
            imagealphablending($alpha, false);
            imagefill($alpha, 0, 0, imagecolorallocatealpha($alpha, 0, 0, 0, 127));
            imagecopy($alpha, $gambar, 0, 0, 0, 0, $lebar, $tinggi);
            $gambar = $alpha;
        }

        imagecopyresampled($hasil, $gambar, 0, 0, 0, 0, imagesx($hasil), imagesy($hasil), $lebar, $tinggi);

        return $hasil;
    }

    /** Foto HP sering tersimpan miring dengan catatan arah di EXIF, yang hilang saat dikonversi. */
    private static function orientasi(UploadedFile $berkas): int
    {
        if ($berkas->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return 1;
        }

        // EXIF rusak hanya memunculkan peringatan; foto tetap diproses apa adanya.
        $exif = @exif_read_data($berkas->getRealPath());

        return (int) ($exif['Orientation'] ?? 1);
    }

    private static function tegakkan(GdImage $gambar, int $orientasi): GdImage
    {
        // Sudut imagerotate berlawanan arah jarum jam.
        $sudut = match ($orientasi) {
            3 => 180,
            5, 6 => 270,
            7, 8 => 90,
            default => 0,
        };

        if ($sudut !== 0) {
            $gambar = imagerotate($gambar, $sudut, 0);
        }

        match ($orientasi) {
            2, 5, 7 => imageflip($gambar, IMG_FLIP_HORIZONTAL),
            4 => imageflip($gambar, IMG_FLIP_VERTICAL),
            default => null,
        };

        return $gambar;
    }
}
