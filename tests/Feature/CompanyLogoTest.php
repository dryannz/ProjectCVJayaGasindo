<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CompanyLogoTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('halamanBerlogo')]
    public function test_logo_file_replaces_the_placeholder(string $route, ?string $role): void
    {
        // Memakai file yang pasti ada di folder public sebagai logo.
        config(['perusahaan.logo' => 'favicon.ico']);

        $this->bukaSebagai($role)->get(route($route))
            ->assertOk()
            ->assertSee('src="'.asset('favicon.ico').'?v=', false)
            ->assertDontSee('>MJ</span>', false);
    }

    #[DataProvider('halamanBerlogo')]
    public function test_placeholder_stays_while_the_logo_file_is_missing(string $route, ?string $role): void
    {
        config(['perusahaan.logo' => 'images/belum-ada.png']);

        $this->bukaSebagai($role)->get(route($route))
            ->assertOk()
            ->assertSee('>MJ</span>', false)
            ->assertDontSee('belum-ada.png');
    }

    #[DataProvider('headerArea')]
    public function test_each_area_header_names_the_area_and_the_role(string $route, string $role, string $area, string $label): void
    {
        $this->bukaSebagai($role)->get(route($route))
            ->assertOk()
            ->assertSee('Area<br>'.$area.'</span>', false)
            ->assertSeeText($label);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function headerArea(): array
    {
        return [
            'admin' => ['admin.dashboard', 'admin_sales', 'Admin Sales', 'Admin / Sales'],
            'pimpinan' => ['pimpinan.dashboard', 'pimpinan', 'Pimpinan', 'Pimpinan'],
            'teknisi' => ['teknisi.work-order', 'teknisi', 'Teknisi', 'Teknisi'],
        ];
    }

    /** @return array<string, array{string, string|null}> */
    public static function halamanBerlogo(): array
    {
        return [
            'situs publik' => ['home', null],
            'login' => ['login', null],
            'area admin' => ['admin.dashboard', 'admin_sales'],
            'area pimpinan' => ['pimpinan.dashboard', 'pimpinan'],
            'area teknisi' => ['teknisi.work-order', 'teknisi'],
        ];
    }

    private function bukaSebagai(?string $role): static
    {
        return $role === null ? $this : $this->actingAs(Petugas::factory()->create(['role' => $role]));
    }
}
