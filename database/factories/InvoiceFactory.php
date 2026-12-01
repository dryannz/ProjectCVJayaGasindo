<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Petugas;
use App\Models\Po;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invno' => 'INV/'.fake()->unique()->numerify('######'),
            'idpetugas' => Petugas::factory(),
            'date' => now()->toDateString(),
            'jatuh_tempo' => now()->addDays(30)->toDateString(),
            'location' => 'Bekasi',
            'project' => 'Proyek '.fake()->word(),
            'attn' => fake()->name(),
            'rev' => 'Rev- 00',
            'subtotal' => 1000000,
            'discount' => 0,
            'diskon_persen' => 0,
            'kena_ppn' => false,
            'ppn_persen' => 0,
            'ppn' => 0,
            'kena_pph' => false,
            'pph_persen' => 0,
            'pph' => 0,
            'pono' => Po::factory()->diproses(),
            'total' => 1000000,
            'status_bayar' => Invoice::STATUS_BELUM_LUNAS,
            'tgl_lunas' => null,
            'tgl_bast' => null,
            'syarat_pembayaran' => '30 hari',
            'catatan_pembayaran' => null,
            'dibatalkan_at' => null,
            'alasan_batal' => null,
        ];
    }
}
