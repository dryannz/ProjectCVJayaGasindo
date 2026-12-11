<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CompanyContactTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'perusahaan.nama' => 'PT Nama Baru',
            'perusahaan.tagline' => 'Slogan baru kami.',
            'perusahaan.alamat' => 'Jalan Contoh 1, Bekasi',
            'perusahaan.peta' => null,
            'perusahaan.telepon' => '(021) 555-0101',
            'perusahaan.whatsapp' => '081234567890',
            'perusahaan.email' => 'halo@namabaru.co.id',
            'perusahaan.jam_operasional' => 'Senin - Jumat, 09.00 - 16.00 WIB',
        ]);
    }

    #[DataProvider('halaman')]
    public function test_footer_and_contact_page_follow_the_company_config(string $route): void
    {
        $this->get(route($route))
            ->assertOk()
            ->assertSee('PT Nama Baru')
            ->assertSee('Slogan baru kami.')
            ->assertSee('href="tel:0215550101"', false)
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('mailto:halo@namabaru.co.id', false)
            ->assertSee('Senin - Jumat, 09.00 - 16.00 WIB')
            ->assertDontSee('Mandiri Jaya Gasindo Engineering')
            ->assertDontSee('0812-0000-0000')
            ->assertDontSee('info@jayagasindo.com');
    }

    /** @return array<string, array{string}> */
    public static function halaman(): array
    {
        return ['beranda' => ['home'], 'kontak' => ['contact'], 'tentang' => ['about'], 'layanan' => ['services']];
    }

    public function test_map_follows_the_address_unless_a_map_location_is_set(): void
    {
        $this->get(route('contact'))
            ->assertSee('maps?q=Jalan%20Contoh%201%2C%20Bekasi&amp;output=embed', false);

        config(['perusahaan.peta' => '-6.2,107.0']);

        $this->get(route('contact'))->assertSee('maps?q=-6.2%2C107.0&amp;output=embed', false);
    }

    public function test_unfilled_values_are_hidden(): void
    {
        config([
            'perusahaan.telepon' => '[ISI: Telepon perusahaan]',
            'perusahaan.email' => '',
            'perusahaan.alamat' => '[ISI: Alamat]',
        ]);

        $this->get(route('contact'))
            ->assertOk()
            ->assertDontSee('[ISI')
            ->assertDontSee('href="tel:', false)
            ->assertDontSee('href="mailto:', false)
            ->assertDontSee('<iframe', false);
    }
}
