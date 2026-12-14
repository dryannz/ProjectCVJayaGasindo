<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            'Gas Industri' => Kategori::JENIS_GAS,
            'Gas Media' => Kategori::JENIS_GAS,
            'Jasa Instalasi' => Kategori::JENIS_INSTALASI,
            'Jasa Reparasi dan Perawatan' => Kategori::JENIS_REPARASI,
        ];
        $urutan = 0;

        foreach ($kategori as $nama => $jenisRfq) {
            Kategori::updateOrCreate(
                ['slug' => str($nama)->slug()],
                [
                    'nama' => $nama,
                    'urutan' => ++$urutan,
                    'jenis_rfq' => $jenisRfq,
                ],
            );
        }
    }
}
