<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Lead;
use App\Models\NomorDokumen;
use App\Models\Petugas;
use App\Support\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WaktuBisnisTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // 31 Des 18.30 UTC sama dengan 1 Jan 01.30 WIB: tanggal, bulan, dan tahun sudah berganti di Indonesia.
        $this->travelTo(Carbon::parse('2026-12-31 18:30:00', 'UTC'));
        $this->admin = Petugas::factory()->create(['role' => 'admin_sales']);
    }

    public function test_lead_log_shows_jakarta_time(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.leads.index'))
            ->assertOk()
            ->assertSee('01 Jan 2027')
            ->assertSee('Pukul 01.30');

        $this->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->assertSee('01 Januari 2027, 01:30');
    }

    public function test_lead_date_filter_follows_jakarta_days(): void
    {
        Lead::factory()->create(['nama' => 'Pelanggan Dini Hari']);

        $this->actingAs($this->admin)->get(route('admin.leads.index', ['dari' => '2027-01-01', 'sampai' => '2027-01-01']))
            ->assertOk()
            ->assertSee('Pelanggan Dini Hari');

        $this->get(route('admin.leads.index', ['dari' => '2026-12-31', 'sampai' => '2026-12-31']))
            ->assertOk()
            ->assertDontSee('Pelanggan Dini Hari');
    }

    public function test_new_numbers_use_the_jakarta_date(): void
    {
        $this->assertSame('QT/2027/01/0001', DocumentNumberService::generate(NomorDokumen::JENIS_QUOTATION));
        $this->assertStringStartsWith('RFQ-20270101-', Lead::buatKode());
    }

    public function test_new_quotation_is_dated_today_in_jakarta(): void
    {
        $this->actingAs($this->admin)->get(route('admin.quotation.create'))
            ->assertOk()
            ->assertSee('value="2027-01-01"', false);
    }

    public function test_invoice_can_be_marked_paid_on_the_jakarta_date(): void
    {
        $invoice = Invoice::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.invoice.lunas', $invoice), ['tgl_lunas' => '2027-01-01'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2027-01-01', $invoice->fresh()->tgl_lunas->toDateString());
    }

    public function test_invoice_due_yesterday_in_jakarta_is_overdue(): void
    {
        $invoice = Invoice::factory()->create(['jatuh_tempo' => '2026-12-31']);

        $this->assertTrue($invoice->isOverdue());
        $this->assertSame(1, $invoice->days_overdue);
        $this->actingAs($this->admin)->get(route('admin.invoice.index', ['status' => 'jatuh_tempo']))
            ->assertOk()
            ->assertSee($invoice->invno);
    }
}
