<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Kategori;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private const SITUS = 'https://www.contoh.test';

    private const NOINDEX = '<meta name="robots" content="noindex, nofollow">';

    private const HALAMAN_STATIS = ['home', 'about', 'services', 'katalog.index', 'gallery', 'contact'];

    protected function setUp(): void
    {
        parent::setUp();

        // Membuktikan alamat SEO mengikuti APP_URL, bukan host permintaan.
        config(['app.url' => self::SITUS]);
    }

    private function produk(array $ubahan = []): BarangJasa
    {
        $kategori = Kategori::factory()->create(['nama' => 'Gas Industri', 'slug' => 'gas-industri']);

        return BarangJasa::factory()->create(array_merge([
            'idbarangjasa' => 'BRG-0001',
            'kategori_id' => $kategori->id,
            'nama_barang' => 'Oksigen 6 m3',
            'deskripsi' => 'Tabung oksigen industri.',
            'mode_harga' => 'fix',
            'price' => 125000,
        ], $ubahan));
    }

    /** @return array<int, string> Semua halaman publik dengan isinya. */
    private function halamanPublik(): array
    {
        $produk = $this->produk();

        return [
            ...array_map(fn (string $rute): string => route($rute, absolute: false), self::HALAMAN_STATIS),
            '/katalog/gas-industri',
            route('katalog.produk', $produk, false),
        ];
    }

    private function meta(string $html, string $nama): ?string
    {
        preg_match('/<meta (?:name|property)="'.preg_quote($nama, '/').'" content="([^"]*)">/', $html, $cocok);

        return isset($cocok[1]) ? html_entity_decode($cocok[1], ENT_QUOTES) : null;
    }

    private function canonical(string $html): ?string
    {
        preg_match('/<link rel="canonical" href="([^"]*)">/', $html, $cocok);

        return $cocok[1] ?? null;
    }

    /** @return array<string, array<string, mixed>> JSON-LD halaman, dikunci menurut @type. */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $cocok);
        $hasil = [];

        foreach ($cocok[1] as $isi) {
            $data = json_decode($isi, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('https://schema.org', $data['@context']);
            $hasil[$data['@type']] = $data;
        }

        return $hasil;
    }

    public function test_robots_txt_blocks_private_areas_and_points_to_the_sitemap(): void
    {
        $respons = $this->get('/robots.txt')->assertOk();

        $this->assertStringStartsWith('text/plain', $respons->headers->get('Content-Type'));
        $this->assertSame([
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /teknisi',
            'Disallow: /pimpinan',
            'Disallow: /akun',
            'Disallow: /login',
            'Disallow: /rfq',
            '',
            'Sitemap: '.self::SITUS.'/sitemap.xml',
        ], explode("\n", trim($respons->getContent())));
        // Berkas statis akan dilayani web server lebih dulu dan menutupi route ini.
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    /** @return array<string, array{string, string}> */
    public static function halamanPetugas(): array
    {
        return [
            'dashboard admin' => ['admin_sales', 'admin.dashboard'],
            'daftar admin' => ['admin_sales', 'admin.produk.index'],
            'profil' => ['admin_sales', 'akun.show'],
            'teknisi' => ['teknisi', 'teknisi.work-order'],
            'pimpinan' => ['pimpinan', 'pimpinan.dashboard'],
        ];
    }

    #[DataProvider('halamanPetugas')]
    public function test_staff_pages_are_not_indexed(string $peran, string $rute): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => $peran]))
            ->get(route($rute))
            ->assertOk()
            ->assertSee(self::NOINDEX, false);
    }

    public function test_login_and_rfq_pages_are_not_indexed_and_have_no_canonical(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(self::NOINDEX, false);

        foreach ([$this->get(route('rfq.index')), $this->withSession(['rfq_lead' => 'RFQ-1'])->get(route('rfq.terkirim'))] as $respons) {
            $respons->assertOk()->assertSee(self::NOINDEX, false);
            $this->assertNull($this->canonical($respons->getContent()));
        }
    }

    public function test_public_pages_are_indexable_with_one_heading_and_their_own_description(): void
    {
        $deskripsi = [];

        foreach ($this->halamanPublik() as $jalur) {
            $html = $this->get($jalur)->assertOk()->assertDontSee('name="robots"', false)->getContent();

            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "Jumlah h1 di {$jalur}");
            $this->assertSame(self::SITUS.rtrim($jalur, '/'), $this->canonical($html), "Canonical {$jalur}");
            $deskripsi[$jalur] = $this->meta($html, 'description');
            $this->assertLessThanOrEqual(155, mb_strlen($deskripsi[$jalur]), $jalur);
        }

        $this->assertSame($deskripsi, array_unique($deskripsi));
    }

    public function test_filtered_and_searched_catalogue_points_to_the_main_page(): void
    {
        $this->produk();

        $html = $this->get('/katalog?q=oksigen&tipe=fisik&kategori=gas-industri&page=2')->assertOk()->getContent();

        $this->assertSame(self::SITUS.'/katalog', $this->canonical($html));
        $this->assertSame(self::SITUS.'/katalog', $this->meta($html, 'og:url'));
        $this->assertSame(self::SITUS.'/katalog/gas-industri', $this->canonical($this->get('/katalog/gas-industri?tipe=jasa')->getContent()));
    }

    public function test_sharing_tags_use_the_logo_by_default(): void
    {
        $html = $this->get(route('about'))->getContent();

        $this->assertSame('Tentang Kami | '.config('perusahaan.nama'), $this->meta($html, 'og:title'));
        $this->assertSame($this->meta($html, 'description'), $this->meta($html, 'og:description'));
        $this->assertSame(self::SITUS.'/tentang-kami', $this->meta($html, 'og:url'));
        $this->assertSame('website', $this->meta($html, 'og:type'));
        $this->assertSame('id_ID', $this->meta($html, 'og:locale'));
        $this->assertSame(self::SITUS.'/images/logo.png', $this->meta($html, 'og:image'));
        $this->assertSame('summary', $this->meta($html, 'twitter:card'));
        $this->assertSame($this->meta($html, 'og:title'), $this->meta($html, 'twitter:title'));
        $this->assertSame($this->meta($html, 'og:description'), $this->meta($html, 'twitter:description'));
        $this->assertSame($this->meta($html, 'og:image'), $this->meta($html, 'twitter:image'));
    }

    public function test_product_page_shares_the_product_photo(): void
    {
        $produk = $this->produk(['gambar' => 'produk/oksigen.webp']);
        $foto = Storage::disk('public')->url('produk/oksigen.webp');

        $html = $this->get(route('katalog.produk', $produk))->getContent();

        $this->assertSame('product', $this->meta($html, 'og:type'));
        $this->assertSame($foto, $this->meta($html, 'og:image'));
        $this->assertSame($foto, $this->meta($html, 'twitter:image'));
        $this->assertSame('summary_large_image', $this->meta($html, 'twitter:card'));
        $this->assertSame($foto, $this->jsonLd($html)['Product']['image']);
    }

    public function test_long_product_description_is_cut_between_words(): void
    {
        $asli = str_repeat('Oksigen industri bertekanan <150 bar. ', 12);
        $produk = $this->produk(['deskripsi' => "  {$asli}\n\n"]);

        $deskripsi = $this->meta($this->get(route('katalog.produk', $produk))->getContent(), 'description');

        $this->assertLessThanOrEqual(155, mb_strlen($deskripsi));
        $this->assertStringEndsWith('...', $deskripsi);
        $potongan = substr($deskripsi, 0, -3);
        $this->assertStringStartsWith($potongan, $asli);
        // Karakter setelah potongan bukan huruf atau angka: tidak ada kata yang terbelah.
        $this->assertMatchesRegularExpression('/\A[ .,;:]/', substr($asli, strlen($potongan)));
        $this->assertStringContainsString('<150 bar', $potongan);
    }

    public function test_company_data_lists_only_filled_fields(): void
    {
        config([
            'perusahaan.alamat' => 'Jalan Contoh 1, Bekasi',
            'perusahaan.telepon' => '[ISI: Telepon perusahaan]',
            'perusahaan.jam_operasional' => 'Senin - Sabtu, 08.00 - 17.00 WIB',
        ]);

        foreach ($this->halamanPublik() as $jalur) {
            $this->assertArrayHasKey('LocalBusiness', $this->jsonLd($this->get($jalur)->getContent()), $jalur);
        }

        $usaha = $this->jsonLd($this->get('/')->getContent())['LocalBusiness'];
        $this->assertSame(config('perusahaan.nama'), $usaha['name']);
        $this->assertSame(self::SITUS.'/images/logo.png', $usaha['logo']);
        $this->assertSame('Jalan Contoh 1, Bekasi', $usaha['address']);
        $this->assertSame('Mo-Sa 08:00-17:00', $usaha['openingHours']);
        $this->assertArrayNotHasKey('telephone', $usaha);

        config(['perusahaan.telepon' => '021-555', 'perusahaan.jam_operasional' => 'Setiap hari kerja']);
        $usaha = $this->jsonLd($this->get('/')->getContent())['LocalBusiness'];
        $this->assertSame('021-555', $usaha['telephone']);
        $this->assertArrayNotHasKey('openingHours', $usaha);

        config(['perusahaan.alamat' => '']);
        $usaha = $this->jsonLd($this->get('/')->getContent())['Organization'];
        $this->assertArrayNotHasKey('address', $usaha);
        $this->assertArrayNotHasKey('openingHours', $usaha);
    }

    public function test_product_data_includes_the_public_price(): void
    {
        $produk = $this->produk(['stok' => 0]);

        $data = $this->jsonLd($this->get(route('katalog.produk', $produk))->getContent())['Product'];

        $this->assertSame('Oksigen 6 m3', $data['name']);
        $this->assertSame('Tabung oksigen industri.', $data['description']);
        $this->assertSame('Gas Industri', $data['category']);
        $this->assertSame(self::SITUS.'/katalog/produk/BRG-0001', $data['url']);
        $this->assertArrayNotHasKey('image', $data);
        $this->assertSame(['@type' => 'Offer', 'price' => '125000', 'priceCurrency' => 'IDR', 'availability' => 'https://schema.org/OutOfStock'], $data['offers']);
    }

    /** @return array<string, array{string}> */
    public static function hargaTertutup(): array
    {
        return ['harga sesuai permintaan' => ['rfq'], 'harga khusus' => ['khusus']];
    }

    #[DataProvider('hargaTertutup')]
    public function test_product_data_has_no_price_when_the_price_is_not_public(string $mode): void
    {
        $produk = $this->produk(['mode_harga' => $mode, 'price' => 987654]);

        $html = $this->get(route('katalog.produk', $produk))->getContent();

        $this->assertArrayNotHasKey('offers', $this->jsonLd($html)['Product']);
        $this->assertStringNotContainsString('987654', $html);
    }

    public function test_product_text_cannot_break_out_of_the_script_tag(): void
    {
        $nama = 'Regulator </script><script>alert(1)</script>';
        $produk = $this->produk(['nama_barang' => $nama]);

        $html = $this->get(route('katalog.produk', $produk))->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertSame($nama, $this->jsonLd($html)['Product']['name']);
    }

    public function test_sitemap_lists_public_pages_with_absolute_urls_only(): void
    {
        $this->produk();
        BarangJasa::factory()->nonaktif()->create(['idbarangjasa' => 'BRG-0002']);

        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $alamat = [];

        foreach ($xml->url as $url) {
            $alamat[] = (string) $url->loc;
        }

        $this->assertSame([
            self::SITUS,
            self::SITUS.'/tentang-kami',
            self::SITUS.'/layanan',
            self::SITUS.'/katalog',
            self::SITUS.'/galeri',
            self::SITUS.'/kontak',
            self::SITUS.'/katalog/gas-industri',
            self::SITUS.'/katalog/produk/BRG-0001',
        ], $alamat);
    }
}
