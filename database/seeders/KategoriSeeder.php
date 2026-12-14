<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Gas Industri', 'Gas Media', 'Jasa Instalasi', 'Jasa Reparasi dan Perawatan'] as $indeks => $nama) {
            Kategori::updateOrCreate(
                ['slug' => str($nama)->slug()],
                [
                    'nama' => $nama,
                    'urutan' => $indeks + 1,
                ],
            );
        }
    }
}
