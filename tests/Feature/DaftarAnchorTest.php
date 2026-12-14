<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Kategori;
use App\Models\Petugas;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DaftarAnchorTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string, string|null}> */
    public static function searchableLists(): array
    {
        return [
            'customer' => ['admin.customer.index', 'customers', 'admin_sales'],
            'petugas' => ['admin.petugas.index', 'akunList', 'admin_sales'],
            'produk' => ['admin.produk.index', 'barangJasa', 'admin_sales'],
            'stok' => ['admin.stok.index', 'products', 'admin_sales'],
            'lead' => ['admin.leads.index', 'leads', 'admin_sales'],
            'quotation' => ['admin.quotation.index', 'quotations', 'admin_sales'],
            'po' => ['admin.po.index', 'pos', 'admin_sales'],
            'surat jalan' => ['admin.surat-jalan.index', 'suratJalans', 'admin_sales'],
            'work order' => ['admin.work-order.index', 'workOrders', 'admin_sales'],
            'invoice' => ['admin.invoice.index', 'invoices', 'admin_sales'],
            'work order teknisi' => ['teknisi.work-order', 'workOrders', 'teknisi'],
            'katalog' => ['katalog.index', 'produkList', null],
            'katalog kategori' => ['katalog.kategori', 'produkList', null],
        ];
    }

    /** Kata kunci yang pasti tidak cocok: anchor harus tetap ada di posisi pesan kosong. */
    #[DataProvider('searchableLists')]
    public function test_searching_and_paging_land_on_the_result_list(string $route, string $variable, ?string $role): void
    {
        if ($role !== null) {
            $this->actingAs(Petugas::factory()->create(['role' => $role]));
        }

        $parameter = $route === 'katalog.kategori' ? ['kategori' => Kategori::factory()->create()->slug] : [];
        $response = $this->get(route($route, [...$parameter, 'q' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->assertViewHas($variable, fn (LengthAwarePaginator $page): bool => str_ends_with($page->url(2), '#daftar'));

        $xpath = $this->xpath($response->getContent());
        $forms = $xpath->query('//form[.//input[@name="q"]]');

        $this->assertGreaterThan(0, $forms->length);

        foreach ($forms as $form) {
            $this->assertStringEndsWith('#daftar', $form->getAttribute('action'));
        }

        $lists = $xpath->query('//*[@id="daftar"]');

        $this->assertCount(1, $lists);
        $this->assertStringContainsString('scroll-mt-', $lists->item(0)->getAttribute('class'));
    }

    public function test_rendered_pagination_links_keep_the_search_and_the_anchor(): void
    {
        BarangJasa::factory()->count(11)->create(['nama_barang' => 'Gas Uji']);

        $this->get(route('katalog.index', ['q' => 'Gas Uji']))
            ->assertOk()
            ->assertSee('q=Gas%20Uji&amp;page=2#daftar', false);
    }

    public function test_status_filters_jump_to_the_list_but_clearing_does_not(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']));

        $links = $this->links($this->get(route('admin.leads.index', ['q' => 'x']))->getContent());

        $this->assertContains(route('admin.leads.index').'#daftar', $links);
        $this->assertContains(route('admin.leads.index', ['status' => 'baru']).'#daftar', $links);
        $this->assertSame(route('admin.leads.index'), $links['Hapus pencarian']);
    }

    public function test_stock_filters_jump_to_the_list(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']));

        $links = $this->links($this->get(route('admin.stok.index'))->getContent());

        $this->assertContains(route('admin.stok.index').'#daftar', $links);
        $this->assertContains(route('admin.stok.index', ['stok' => 'menipis']).'#daftar', $links);
        $this->assertContains(route('admin.stok.index', ['stok' => 'habis']).'#daftar', $links);
    }

    public function test_catalogue_category_filters_jump_to_the_list_but_reset_does_not(): void
    {
        $category = Kategori::factory()->create();

        $html = $this->get(route('katalog.index'))->getContent();
        $xpath = $this->xpath($html);
        $filters = array_map(fn (DOMElement $link): string => $link->getAttribute('href'), iterator_to_array($xpath->query('//nav[@aria-label="Kategori katalog"]//a')));

        $this->assertSame([
            route('katalog.index').'#daftar',
            route('katalog.kategori', ['kategori' => $category->slug]).'#daftar',
        ], $filters);
        $this->assertSame(route('katalog.index'), $xpath->query('//a[@aria-label="Reset filter katalog"]')->item(0)->getAttribute('href'));
    }

    public function test_empty_search_says_nothing_matched_instead_of_nothing_exists(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.customer.index', ['q' => 'tidak-ada']))
            ->assertSee('Tidak ada customer yang cocok dengan pencarian ini.')
            ->assertDontSee('Belum ada customer.')
            ->assertSee('href="'.route('admin.customer.index').'"', false);

        $this->actingAs(Petugas::factory()->create(['role' => 'teknisi']))
            ->get(route('teknisi.work-order', ['q' => 'tidak-ada']))
            ->assertSee('Tidak ada Work Order yang cocok.')
            ->assertDontSee('Belum ada Work Order yang ditugaskan.')
            ->assertSee('Hapus pencarian');

        $this->get(route('teknisi.work-order'))->assertSee('Belum ada Work Order yang ditugaskan.')->assertDontSee('Hapus pencarian');
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8">'.$html);

        return new DOMXPath($document);
    }

    /** @return array<int|string, string> tautan per href; "Hapus pencarian" juga bisa diambil lewat teksnya */
    private function links(string $html): array
    {
        $links = [];

        foreach ($this->xpath($html)->query('//main//a[@href]') as $link) {
            $teks = trim($link->textContent);
            $links[$teks === 'Hapus pencarian' ? $teks : count($links)] = $link->getAttribute('href');
        }

        return $links;
    }
}
