<?php

namespace Database\Factories;

use App\Models\DetailInvoice;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailInvoice>
 */
class DetailInvoiceFactory extends Factory
{
    protected $model = DetailInvoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invno' => Invoice::factory(),
            'detail_po_id' => null,
            'detail_surat_jalan_id' => null,
            'detail_work_order_id' => null,
            'nama_barang' => fake()->words(3, true),
            'unit' => 'pcs',
            'qty' => 1,
            'harga_satuan' => 100000,
            'jumlah' => 100000,
        ];
    }
}
