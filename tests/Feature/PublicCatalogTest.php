<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Kategori;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_lists_active_products_and_hides_inactive_products(): void
    {
        $activeProduct = BarangJasa::factory()->create(['nama_barang' => 'Regulator Aktif']);
        $inactiveProduct = BarangJasa::factory()->nonaktif()->create(['nama_barang' => 'Regulator Nonaktif']);

        $response = $this->get(route('katalog.index'));

        $response->assertOk()
            ->assertSee($activeProduct->nama_barang)
            ->assertDontSee($inactiveProduct->nama_barang);
    }

    public function test_public_catalog_filters_products_by_category_and_type(): void
    {
        $category = Kategori::factory()->create(['nama' => 'Gas Industri', 'slug' => 'gas-industri']);
        $matchingProduct = BarangJasa::factory()->jasa()->create([
            'kategori_id' => $category->id,
            'nama_barang' => 'Instalasi Gas Industri',
        ]);
        $otherProduct = BarangJasa::factory()->create(['nama_barang' => 'Selang Umum']);

        $response = $this->get(route('katalog.index', [
            'kategori' => $category->slug,
            'tipe' => 'jasa',
        ]));

        $response->assertOk()
            ->assertSee($matchingProduct->nama_barang)
            ->assertDontSee($otherProduct->nama_barang);
    }

    public function test_category_page_shows_sidebar_with_active_category_and_name_in_list_heading(): void
    {
        $category = Kategori::factory()->create(['nama' => 'Gas Industri', 'slug' => 'gas-industri']);
        $otherCategory = Kategori::factory()->create(['nama' => 'Perlengkapan', 'slug' => 'perlengkapan']);
        BarangJasa::factory()->count(2)->create(['kategori_id' => $category->id]);
        BarangJasa::factory()->create(['kategori_id' => null]);

        $response = $this->get(route('katalog.kategori', $category->slug))->assertOk();

        $xpath = $this->xpath($response->getContent());
        $links = $xpath->query('//nav[@aria-label="Kategori katalog"]//a');

        $this->assertSame(4, $links->length);
        $this->assertStringContainsString('Lainnya', $links->item(3)->textContent);

        $active = $xpath->query('//nav[@aria-label="Kategori katalog"]//a[@aria-current="page"]');

        $this->assertSame(1, $active->length);
        $this->assertStringContainsString('Gas Industri', $active->item(0)->textContent);
        $this->assertStringContainsString('bg-[#0b1f3a]', $active->item(0)->getAttribute('class'));
        $this->assertSame(
            route('katalog.kategori', $otherCategory->slug).'#daftar',
            $xpath->query('//nav[@aria-label="Kategori katalog"]//a[contains(., "Perlengkapan")]')->item(0)->getAttribute('href'),
        );

        $heading = $xpath->query('//*[@id="daftar"]/preceding::h2[contains(@class, "text-3xl")][1]');

        $this->assertSame('Gas Industri', trim($heading->item(0)->textContent));
        $response->assertSee('2 produk dan jasa');
    }

    public function test_public_product_detail_hides_private_price_values(): void
    {
        $product = BarangJasa::factory()->rfq()->create([
            'nama_barang' => 'Jasa Pengisian Gas',
            'price' => 765000,
        ]);

        $response = $this->get(route('katalog.produk', $product));

        $response->assertOk()
            ->assertSee('Harga sesuai permintaan')
            ->assertDontSee('765.000')
            ->assertDontSee('765000');
    }

    public function test_public_product_detail_returns_not_found_for_inactive_product(): void
    {
        $product = BarangJasa::factory()->nonaktif()->create();

        $this->get(route('katalog.produk', $product))->assertNotFound();
    }

    public function test_sitemap_contains_public_catalog_urls_only(): void
    {
        $category = Kategori::factory()->create(['slug' => 'perlengkapan']);
        $activeProduct = BarangJasa::factory()->create(['kategori_id' => $category->id]);
        $inactiveProduct = BarangJasa::factory()->nonaktif()->create();

        $response = $this->get(route('sitemap'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee(route('katalog.index'), false)
            ->assertSee(route('katalog.kategori', ['kategori' => $category->slug]), false)
            ->assertSee(route('katalog.produk', $activeProduct), false)
            ->assertDontSee(route('katalog.produk', $inactiveProduct), false);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8">'.$html);

        return new DOMXPath($document);
    }
}
