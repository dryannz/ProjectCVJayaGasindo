<?php

namespace Tests\Feature;

use App\Models\Kategori;
use Database\Seeders\KategoriSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_the_seeder_twice_keeps_four_categories_in_order(): void
    {
        $this->seed(KategoriSeeder::class);
        $this->seed(KategoriSeeder::class);

        $this->assertSame([
            ['Gas Industri', 'gas-industri', 1, 'gas'],
            ['Gas Media', 'gas-media', 2, 'gas'],
            ['Jasa Instalasi', 'jasa-instalasi', 3, 'instalasi'],
            ['Jasa Reparasi dan Perawatan', 'jasa-reparasi-dan-perawatan', 4, 'reparasi'],
        ], Kategori::query()->orderBy('urutan')->get()->map(fn (Kategori $kategori): array => [$kategori->nama, $kategori->slug, $kategori->urutan, $kategori->jenis_rfq])->all());
    }
}
