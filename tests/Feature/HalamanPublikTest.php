<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HalamanPublikTest extends TestCase
{
    private string $folderPublik;

    protected function setUp(): void
    {
        parent::setUp();

        // Folder publik sementara, supaya hasil tidak bergantung pada foto yang ada di proyek.
        $this->folderPublik = storage_path('framework/testing/publik-'.uniqid());
        File::ensureDirectoryExists($this->folderPublik.'/images/galeri');
        $this->app->usePublicPath($this->folderPublik);
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folderPublik);

        parent::tearDown();
    }

    private function buatFoto(string $nama, int $lebar, int $tinggi): void
    {
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        $path = $this->folderPublik.'/images/'.$nama;
        str_ends_with($nama, '.webp') ? imagewebp($gambar, $path) : imagejpeg($gambar, $path);
    }

    /** @return array<int, string> Tag img yang menunjuk ke berkas itu. */
    private function tagFoto(string $html, string $berkas): array
    {
        preg_match_all('#<img[^>]*src="[^"]*images/'.preg_quote($berkas, '#').'\?v=\d+"[^>]*>#', $html, $cocok);

        return $cocok[0];
    }

    /** @return array<string, array{string}> */
    public static function halaman(): array
    {
        return ['beranda' => ['/'], 'galeri' => ['/galeri']];
    }

    #[DataProvider('halaman')]
    public function test_page_shows_no_placeholder_wording(string $jalur): void
    {
        $html = $this->get($jalur)->assertOk()->getContent();

        $this->assertStringNotContainsStringIgnoringCase('placeholder', $html);
        $this->assertStringNotContainsString('images/hero.', $html);
        $this->assertStringNotContainsString('images/galeri/', $html);
    }

    public function test_hero_photo_is_shown_when_present_and_loads_first(): void
    {
        $this->buatFoto('hero.jpg', 640, 480);

        $html = $this->get('/')->getContent();
        $tag = $this->tagFoto($html, 'hero.jpg');

        $this->assertCount(1, $tag);
        $this->assertStringContainsString('width="640" height="480"', $tag[0]);
        $this->assertStringContainsString('fetchpriority="high"', $tag[0]);
        $this->assertMatchesRegularExpression('/alt="[^"]{10,}"/', $tag[0]);
        $this->assertStringNotContainsString('loading=', $tag[0]);
        $this->assertStringNotContainsString('>GAS<', $html);
    }

    public function test_webp_hero_is_preferred_over_jpg(): void
    {
        $this->buatFoto('hero.jpg', 640, 480);
        $this->buatFoto('hero.webp', 800, 600);

        $html = $this->get('/')->getContent();

        $this->assertCount(1, $this->tagFoto($html, 'hero.webp'));
        $this->assertCount(0, $this->tagFoto($html, 'hero.jpg'));
    }

    public function test_gallery_shows_photos_by_slug_and_keeps_the_box_for_the_rest(): void
    {
        $this->buatFoto('galeri/instalasi-jalur-pipa-gas.webp', 600, 400);
        $this->buatFoto('galeri/reparasi-tangki.jpg', 500, 300);

        $html = $this->get('/galeri')->getContent();

        foreach (['instalasi-jalur-pipa-gas.webp' => ['Instalasi jalur pipa gas', '600', '400'], 'reparasi-tangki.jpg' => ['Reparasi tangki', '500', '300']] as $berkas => [$label, $lebar, $tinggi]) {
            $tag = $this->tagFoto($html, 'galeri/'.$berkas);
            $this->assertCount(1, $tag, $berkas);
            $this->assertStringContainsString('loading="lazy"', $tag[0]);
            $this->assertStringContainsString("width=\"{$lebar}\" height=\"{$tinggi}\"", $tag[0]);
            $this->assertMatchesRegularExpression('/alt="[^"]*'.preg_quote(mb_strtolower($label), '/').'[^"]*"/i', $tag[0]);
        }

        $this->assertStringNotContainsString('persiapan-tabung-industri', $html);
        $this->assertSame(1, substr_count($html, 'bg-gradient-to-br'));
    }
}
