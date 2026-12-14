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
            ['Gas Industri', 'gas-industri', 1],
            ['Gas Media', 'gas-media', 2],
            ['Jasa Instalasi', 'jasa-instalasi', 3],
            ['Jasa Reparasi dan Perawatan', 'jasa-reparasi-dan-perawatan', 4],
        ], Kategori::query()->orderBy('urutan')->get()->map(fn (Kategori $kategori): array => [$kategori->nama, $kategori->slug, $kategori->urutan])->all());
    }
}
