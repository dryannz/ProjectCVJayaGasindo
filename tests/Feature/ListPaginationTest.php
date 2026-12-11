<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Kategori;
use App\Models\Petugas;
use App\Models\StokMutasi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ListPaginationTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string, string|null}> */
    public static function lists(): array
    {
        return [
            'produk' => ['admin.produk.index', 'barangJasa', 'admin_sales'],
            'kategori' => ['admin.kategori.index', 'kategoris', 'admin_sales'],
            'customer' => ['admin.customer.index', 'customers', 'admin_sales'],
            'lead' => ['admin.leads.index', 'leads', 'admin_sales'],
            'quotation' => ['admin.quotation.index', 'quotations', 'admin_sales'],
            'po' => ['admin.po.index', 'pos', 'admin_sales'],
            'surat jalan' => ['admin.surat-jalan.index', 'suratJalans', 'admin_sales'],
            'work order' => ['admin.work-order.index', 'workOrders', 'admin_sales'],
            'invoice' => ['admin.invoice.index', 'invoices', 'admin_sales'],
            'stok produk' => ['admin.stok.index', 'products', 'admin_sales'],
            'stok riwayat' => ['admin.stok.index', 'mutations', 'admin_sales'],
            'work order teknisi' => ['teknisi.work-order', 'workOrders', 'teknisi'],
            'katalog' => ['katalog.index', 'produkList', null],
        ];
    }

    #[DataProvider('lists')]
    public function test_every_list_shows_ten_rows_per_page(string $route, string $variable, ?string $role): void
    {
        if ($role !== null) {
            $this->actingAs(Petugas::factory()->create(['role' => $role]));
        }

        $this->get(route($route))
            ->assertOk()
            ->assertViewHas($variable, fn (LengthAwarePaginator $page): bool => $page->perPage() === 10);
    }

    public function test_category_catalogue_and_stock_card_show_ten_rows_per_page(): void
    {
        $category = Kategori::factory()->create();
        $product = BarangJasa::factory()->create();
        StokMutasi::factory()->count(11)->create(['idbarangjasa' => $product->idbarangjasa]);

        $this->get(route('katalog.kategori', ['kategori' => $category->slug]))
            ->assertViewHas('produkList', fn (LengthAwarePaginator $page): bool => $page->perPage() === 10);

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.stok.show', $product))
            ->assertViewHas('mutations', fn (LengthAwarePaginator $page): bool => $page->count() === 10 && $page->total() === 11);
    }

    public function test_stock_list_and_history_are_paged_independently_and_keep_the_filter(): void
    {
        BarangJasa::factory()->count(11)->sequence(fn ($sequence): array => [
            'nama_barang' => sprintf('Barang %02d', $sequence->index + 1),
            'stok' => 2,
        ])->create();

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.stok.index', ['stok' => 'menipis', 'page' => 2, 'halaman_riwayat' => 1]))
            ->assertOk()
            ->assertViewHas('products', fn (LengthAwarePaginator $page): bool => $page->count() === 1 && $page->total() === 11 && str_contains($page->url(1), 'stok=menipis'))
            ->assertSee('Barang 11')
            ->assertDontSee('Barang 10')
            ->assertSee('Menampilkan');
    }

    public function test_stock_page_beyond_the_last_one_offers_the_way_back(): void
    {
        BarangJasa::factory()->create(['stok' => 2]);

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.stok.index', ['page' => 9]))
            ->assertSee('Tidak ada produk di halaman ini.')
            ->assertSee('Ke halaman pertama');
    }
}
