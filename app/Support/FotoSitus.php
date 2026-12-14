<?php

namespace App\Support;

/** Foto statis situs publik di public/images. Cukup menaruh berkasnya, tanpa mengubah kode. */
class FotoSitus
{
    /**
     * Cari <nama>.webp lalu <nama>.jpg. Null bila tidak ada atau berkasnya bukan gambar.
     *
     * @return array{url: string, lebar: int, tinggi: int}|null
     */
    public static function cari(string $nama): ?array
    {
        foreach (['webp', 'jpg'] as $ekstensi) {
            $jalur = "images/{$nama}.{$ekstensi}";
            $berkas = public_path($jalur);

            // Berkas rusak hanya memunculkan peringatan; anggap tidak ada.
            $ukuran = is_file($berkas) ? @getimagesize($berkas) : false;

            if ($ukuran !== false) {
                return ['url' => asset($jalur).'?v='.filemtime($berkas), 'lebar' => $ukuran[0], 'tinggi' => $ukuran[1]];
            }
        }

        return null;
    }
}
