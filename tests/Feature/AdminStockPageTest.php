<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\StokMutasi;
use App\Models\SuratJalan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class AdminStockPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_with_a_surat_jalan_reference_links_to_the_document(): void
    {
        $nomorSuratJalan = '12-001/MJGE-DF/SJ/XII/2026';
        $suratJalan = SuratJalan::factory()->diterbitkan()->create(['nosuratjalan' => $nomorSuratJalan]);
        StokMutasi::factory()->create([
            'jenis' => StokMutasi::JENIS_KELUAR,
            'referensi_tipe' => 'sj',
            'referensi_id' => $nomorSuratJalan,
        ]);

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.stok.index'))
            ->assertOk()
            ->assertSee($nomorSuratJalan)
            ->assertSee(route('admin.surat-jalan.show', $suratJalan), false);
    }

    public function test_history_with_a_po_reference_links_to_the_po(): void
    {
        $po = Po::factory()->diproses()->create();
        StokMutasi::factory()->create([
            'referensi_tipe' => 'po',
            'referensi_id' => $po->pono,
        ]);

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.stok.index'))
            ->assertOk()
            ->assertSee(route('admin.po.show', $po), false);
    }

    public function test_low_and_empty_filters_count_only_active_physical_products(): void
    {
        BarangJasa::factory()->create(['nama_barang' => 'Barang Aman', 'stok' => 20]);
        BarangJasa::factory()->create(['nama_barang' => 'Barang Menipis', 'stok' => 5]);
        BarangJasa::factory()->create(['nama_barang' => 'Barang Habis', 'stok' => 0]);
        BarangJasa::factory()->create(['nama_barang' => 'Barang Nonaktif', 'stok' => 0, 'is_active' => false]);
        $this->actingAs($this->admin());

        $this->get(route('admin.stok.index'))
            ->assertViewHas('counts', ['semua' => 4, 'menipis' => 1, 'habis' => 1])
            ->assertSee('Barang Nonaktif');

        $this->get(route('admin.stok.index', ['stok' => 'menipis']))
            ->assertSee('Barang Menipis')
            ->assertDontSee('Barang Habis')
            ->assertDontSee('Barang Aman');

        $this->get(route('admin.stok.index', ['stok' => 'habis']))
            ->assertSee('Barang Habis')
            ->assertDontSee('Barang Menipis')
            ->assertDontSee('Barang Nonaktif');
    }

    public function test_a_product_minimum_stock_overrides_the_global_threshold(): void
    {
        config(['inventory.low_stock_threshold' => 5]);
        BarangJasa::factory()->create(['nama_barang' => 'Minimum Tinggi', 'stok' => 15, 'stok_minimum' => 20]);
        BarangJasa::factory()->create(['nama_barang' => 'Tepat Minimum', 'stok' => 20, 'stok_minimum' => 20]);
        BarangJasa::factory()->create(['nama_barang' => 'Minimum Rendah', 'stok' => 4, 'stok_minimum' => 2]);
        BarangJasa::factory()->create(['nama_barang' => 'Bawaan Menipis', 'stok' => 5]);
        BarangJasa::factory()->create(['nama_barang' => 'Bawaan Aman', 'stok' => 6]);

        $this->actingAs($this->admin())
            ->get(route('admin.stok.index', ['stok' => 'menipis']))
            ->assertViewHas('counts', ['semua' => 5, 'menipis' => 3, 'habis' => 0])
            ->assertViewHas('products', fn (LengthAwarePaginator $page): bool => $page->pluck('nama_barang')->all() === ['Bawaan Menipis', 'Minimum Tinggi', 'Tepat Minimum']);
    }

    public function test_stock_card_marks_a_product_low_by_its_own_minimum(): void
    {
        $product = BarangJasa::factory()->create(['stok' => 15, 'stok_minimum' => 20]);

        $this->actingAs($this->admin())
            ->get(route('admin.stok.show', $product))
            ->assertOk()
            ->assertSee('Menipis');
    }

    public function test_search_keeps_the_selected_filter(): void
    {
        BarangJasa::factory()->create(['nama_barang' => 'Regulator Oksigen', 'stok' => 2]);
        BarangJasa::factory()->create(['nama_barang' => 'Selang Oksigen', 'stok' => 30]);

        $this->actingAs($this->admin())
            ->get(route('admin.stok.index', ['stok' => 'menipis', 'q' => 'Oksigen']))
            ->assertSee('Regulator Oksigen')
            ->assertDontSee('Selang Oksigen')
            ->assertSee('<input type="hidden" name="stok" value="menipis">', false);
    }

    public function test_stock_card_shows_only_the_history_of_its_product(): void
    {
        $product = BarangJasa::factory()->create(['stok' => 3]);
        StokMutasi::factory()->create(['idbarangjasa' => $product->idbarangjasa, 'keterangan' => 'Mutasi milik produk ini']);
        StokMutasi::factory()->create(['keterangan' => 'Mutasi produk lain']);

        $this->actingAs($this->admin())
            ->get(route('admin.stok.show', $product))
            ->assertOk()
            ->assertSee($product->nama_barang)
            ->assertSee('Mutasi milik produk ini')
            ->assertDontSee('Mutasi produk lain');
    }

    public function test_stock_card_is_not_available_for_services_or_other_roles(): void
    {
        $service = BarangJasa::factory()->create(['tipe' => 'jasa', 'stok' => null]);
        $product = BarangJasa::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.stok.show', $service))
            ->assertNotFound();

        $this->actingAs(Petugas::factory()->create(['role' => 'teknisi']))
            ->get(route('admin.stok.show', $product))
            ->assertForbidden();
    }

    public function test_incoming_stock_is_recorded_and_returns_to_the_previous_page(): void
    {
        $product = BarangJasa::factory()->create(['nama_barang' => 'Tabung Uji', 'stok' => 2]);
        $card = route('admin.stok.show', $product);

        $this->actingAs($this->admin())
            ->from($card)
            ->post(route('admin.stok.adjust'), [
                'action' => 'masuk',
                'idbarangjasa' => $product->idbarangjasa,
                'qty' => 3,
                'keterangan' => 'Kiriman pemasok',
            ])
            ->assertRedirect($card)
            ->assertSessionHas('success', 'Tercatat: stok Tabung Uji sekarang 5.');

        $this->assertSame(5, $product->fresh()->stok);
    }

    public function test_correction_with_an_unchanged_amount_is_rejected_and_reopens_the_popup(): void
    {
        $product = BarangJasa::factory()->create(['stok' => 4]);

        $this->actingAs($this->admin())
            ->followingRedirects()
            ->from(route('admin.stok.index'))
            ->post(route('admin.stok.adjust'), [
                'action' => 'koreksi',
                'idbarangjasa' => $product->idbarangjasa,
                'stok_baru' => 4,
                'keterangan' => 'Hitung ulang gudang',
            ])
            ->assertOk()
            ->assertSee('Stok aktual sama dengan stok tercatat (4).')
            ->assertSee('data-open-on-load', false)
            ->assertSee('Hitung ulang gudang');

        $this->assertDatabaseCount('stok_mutasi', 0);
    }

    private function admin(): Petugas
    {
        return Petugas::factory()->create(['role' => 'admin_sales']);
    }
}
