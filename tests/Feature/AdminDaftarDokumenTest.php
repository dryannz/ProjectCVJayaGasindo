<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Petugas;
use App\Models\Quotation;
use App\Support\WaktuBisnis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminDaftarDokumenTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Petugas::factory()->create();
    }

    #[DataProvider('halamanDaftar')]
    public function test_document_lists_share_the_same_layout(string $rute, string $judul, string $aksi): void
    {
        $this->actingAs($this->admin)
            ->get(route($rute))
            ->assertOk()
            ->assertSeeInOrder(['Transaksi', $judul, $aksi, 'Semua', 'Status', 'Terapkan', 'Daftar '.$judul, 'Belum ada'])
            ->assertDontSee('Hapus pencarian');

        $this->actingAs($this->admin)
            ->get(route($rute, ['q' => 'tidak-ada']))
            ->assertOk()
            ->assertSee('Hapus pencarian')
            ->assertSee('yang cocok');
    }

    /** @return array<string, array{string, string, string}> */
    public static function halamanDaftar(): array
    {
        return [
            'quotation' => ['admin.quotation.index', 'Quotation', 'Buat quotation'],
            'po' => ['admin.po.index', 'Purchase Order', 'Buat PO dari quotation'],
            'surat jalan' => ['admin.surat-jalan.index', 'Surat Jalan', 'Buat surat jalan dari PO'],
            'work order' => ['admin.work-order.index', 'Work Order', 'Buat Work Order dari PO'],
            'invoice' => ['admin.invoice.index', 'Invoice', 'Buat invoice dari PO'],
        ];
    }

    public function test_expired_quotation_is_counted_and_listed_as_expired_not_sent(): void
    {
        $lewat = Quotation::factory()->terkirim()->create(['berlaku_sampai' => now()->subDay()->toDateString()]);
        $berlaku = Quotation::factory()->terkirim()->create(['berlaku_sampai' => now()->addWeek()->toDateString()]);

        $this->actingAs($this->admin)
            ->get(route('admin.quotation.index', ['status' => 'terkirim']))
            ->assertOk()
            ->assertSee($berlaku->nomor_quotation)
            ->assertDontSee($lewat->nomor_quotation)
            ->assertViewHas('ringkasan', fn ($ringkasan) => $ringkasan['terkirim'] === 1 && $ringkasan['kadaluarsa'] === 1);
    }

    public function test_overdue_invoice_shows_a_positive_number_of_days(): void
    {
        Invoice::factory()->create(['jatuh_tempo' => WaktuBisnis::hariIni()->subDays(3)->toDateString()]);

        $this->actingAs($this->admin)
            ->get(route('admin.invoice.index'))
            ->assertOk()
            ->assertSee('3 hari terlambat')
            ->assertDontSee('-3 hari terlambat');
    }

    public function test_sidebar_groups_menus_and_opens_the_active_group(): void
    {
        $halaman = $this->actingAs($this->admin)->get(route('admin.stok.index'))->assertOk();

        $halaman->assertSeeInOrder(['Dashboard', 'Pelanggan', 'Lead Log', 'Transaksi', 'Quotation', 'Invoice', 'Produk &amp; Stok', 'Stok', 'Pengaturan', 'Akun Petugas'], false);
        $this->assertSame(1, preg_match_all('/<details class="group\/menu"\s+open/', $halaman->getContent()));
        $this->assertMatchesRegularExpression('/<details class="group\/menu"\s+open\s*>(?:(?!<\/details>).)*Produk &amp; Stok/s', $halaman->getContent());
    }
}
