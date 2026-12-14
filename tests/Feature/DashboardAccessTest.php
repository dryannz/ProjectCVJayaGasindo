<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Petugas;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function dashboardRoutes(): array
    {
        return [
            'dashboard admin sales' => ['admin.dashboard'],
            'dashboard pimpinan' => ['pimpinan.dashboard'],
        ];
    }

    #[DataProvider('dashboardRoutes')]
    public function test_guest_is_redirected_to_login(string $routeName): void
    {
        $this->get(route($routeName))->assertRedirect(route('login'));
    }

    #[DataProvider('dashboardRoutes')]
    public function test_technician_is_forbidden(string $routeName): void
    {
        $this->actingAs(Petugas::factory()->teknisi()->create())
            ->get(route($routeName))
            ->assertForbidden();
    }

    public function test_admin_sales_cannot_open_the_pimpinan_dashboard(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('pimpinan.dashboard'))
            ->assertForbidden();
    }

    public function test_pimpinan_cannot_open_the_admin_dashboard(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_sales_sees_follow_ups_and_links_to_low_stock_products(): void
    {
        $produk = BarangJasa::factory()->habis()->create(['nama_barang' => 'Tabung Oksigen 6 m3']);

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Perlu ditindaklanjuti')
            ->assertSee('Tabung Oksigen 6 m3')
            ->assertSee(route('admin.produk.edit', $produk->idbarangjasa), false)
            ->assertSee(route('admin.invoice.index', ['status' => 'jatuh_tempo']), false);
    }

    public function test_pimpinan_dashboard_is_read_only(): void
    {
        BarangJasa::factory()->habis()->create(['nama_barang' => 'Tabung Oksigen 6 m3']);

        $response = $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Pimpinan')
            ->assertSee('Tabung Oksigen 6 m3')
            ->assertDontSee(url('/admin'), false);

        // Satu-satunya form POST adalah tombol keluar; filter periode memakai GET.
        $this->assertSame(1, substr_count($response->getContent(), 'method="POST"'));
    }

    public function test_empty_pimpinan_dashboard_shows_empty_states(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada data.')
            ->assertSee('Tidak ada invoice yang lewat jatuh tempo.')
            ->assertSee('Rp 0');
    }

    public function test_period_comes_from_the_query_string(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard', ['periode' => 'manual', 'dari' => '2026-11-01', 'sampai' => '2026-11-30']))
            ->assertOk()
            ->assertSee('1 November 2026 – 30 November 2026');
    }

    public function test_invalid_period_falls_back_to_this_month_with_a_message(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));

        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']))
            ->get(route('admin.dashboard', ['periode' => 'manual', 'dari' => '2026-12-10', 'sampai' => '2026-12-01']))
            ->assertOk()
            ->assertSee('Tanggal akhir tidak boleh sebelum tanggal awal.')
            ->assertSee('1 Desember 2026 – 31 Desember 2026');
    }
}
