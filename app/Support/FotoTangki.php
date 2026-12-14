<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Foto tangki kiriman pemohon RFQ. Disimpan di disk privat dengan nama acak,
 * sehingga hanya bisa dibuka lewat route admin.
 */
class FotoTangki
{
    public const DISK = 'local';

    public const MAKS_KILOBYTE = 2048;

    private const FOLDER = 'tangki';

    /** Simpan isi berkas WebP, lalu kembalikan path-nya. */
    public static function simpan(string $webp): string
    {
        $path = self::FOLDER.'/'.Str::random(40).'.webp';

        if (! Storage::disk(self::DISK)->put($path, $webp)) {
            throw new RuntimeException('Foto tangki gagal disimpan.');
        }

        return $path;
    }

    /** @param array<int, string> $path */
    public static function hapus(array $path): void
    {
        Storage::disk(self::DISK)->delete($path);
    }

    public static function path(string $namaBerkas): string
    {
        return self::FOLDER.'/'.$namaBerkas;
    }
}
