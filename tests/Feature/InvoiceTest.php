<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Customer;
use App\Models\DetailPo;
use App\Models\DetailSuratJalan;
use App\Models\DetailWorkOrder;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use App\Support\InvoiceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Petugas::factory()->create(['role' => 'admin_sales']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_creates_an_invoice_from_delivered_and_completed_sources_with_snapshot_prices(): void
    {
        Carbon::setTestNow('2026-12-01');
        $sources = $this->createSources();

        $invoice = app(InvoiceService::class)->create($sources['po'], [
            'date' => '2026-12-01',
            'items' => [
                ['source_type' => 'surat_jalan', 'source_id' => $sources['surat_detail']->id, 'qty' => 2],
                ['source_type' => 'work_order', 'source_id' => $sources['work_detail']->id, 'qty' => 1],
            ],
            'diskon_persen' => 5,
            'kena_ppn' => true,
            'ppn_persen' => 11,
            'kena_pph' => true,
            'pph_persen' => 2,
            'syarat_pembayaran' => '30 hari',
        ], $this->admin->idpetugas);

        $this->assertStringContainsString('2612', $invoice->invno);
        $this->assertStringContainsString('INV-ABCD', $invoice->invno);
        $this->assertSame('2026-12-31', $invoice->jatuh_tempo->toDateString());
        $this->assertSame(2, $invoice->details->where('detail_surat_jalan_id', $sources['surat_detail']->id)->sole()->qty);
        $this->assertSame(125000, (int) $invoice->details->where('detail_surat_jalan_id', $sources['surat_detail']->id)->sole()->harga_satuan);
        $this->assertSame(450000, (int) $invoice->details->where('detail_work_order_id', $sources['work_detail']->id)->sole()->harga_satuan);
        $this->assertSame(700000, (int) $invoice->subtotal);
        $this->assertDatabaseHas('detail_invoice_sj', [
            'invno' => $invoice->invno,
            'nosuratjalan' => $sources['surat_jalan']->nosuratjalan,
        ]);
    }

    public function test_it_prevents_overbilling_and_cancellation_releases_source_quantity(): void
    {
        $sources = $this->createSources(2, 0);
        $service = app(InvoiceService::class);
        $payload = [
            'date' => today()->toDateString(),
            'items' => [['source_type' => 'surat_jalan', 'source_id' => $sources['surat_detail']->id, 'qty' => 2]],
            'kena_ppn' => false,
            'kena_pph' => false,
        ];

        $invoice = $service->create($sources['po'], $payload, $this->admin->idpetugas);

        try {
            $service->create($sources['po'], $payload, $this->admin->idpetugas);
            $this->fail('Expected duplicate billing to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.qty', $exception->errors());
        }

        $service->cancel($invoice, 'Customer meminta koreksi dokumen.');
        $replacement = $service->create($sources['po'], $payload, $this->admin->idpetugas);

        $this->assertNotSame($invoice->invno, $replacement->invno);
        $this->assertSame(2, $replacement->details->sole()->qty);
    }

    public function test_payment_date_is_locked_and_can_be_reversed_before_cancellation(): void
    {
        Carbon::setTestNow('2026-12-01');
        $sources = $this->createSources(1, 0);
        $service = app(InvoiceService::class);
        $invoice = $service->create($sources['po'], $this->invoicePayload($sources), $this->admin->idpetugas);

        try {
            $service->markPaid($invoice, '2026-12-02');
            $this->fail('Expected a future payment date to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tgl_lunas', $exception->errors());
        }

        $paid = $service->markPaid($invoice, '2026-12-01');
        $this->assertTrue($paid->isPaid());

        try {
            $service->update($paid, $this->invoicePayload($sources));
            $this->fail('Expected a paid invoice to be locked.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('invoice', $exception->errors());
        }
    }

    public function test_guest_and_technician_cannot_access_invoice_routes(): void
    {
        $sources = $this->createSources(1, 0);
        $invoice = app(InvoiceService::class)->create($sources['po'], $this->invoicePayload($sources), $this->admin->idpetugas);
        $technician = Petugas::factory()->teknisi()->create();

        $this->get(route('admin.invoice.index'))->assertRedirect(route('login'));
        $this->get(route('admin.invoice.show', $invoice))->assertRedirect(route('login'));
        $this->actingAs($this->admin)->get(route('admin.invoice.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.invoice.create', $sources['po']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.invoice.show', $invoice))->assertOk();
        $this->actingAs($technician)->get(route('admin.invoice.index'))->assertForbidden();
        $this->actingAs($technician)->get(route('admin.invoice.show', $invoice))->assertForbidden();
    }

    public function test_customer_code_is_required_before_number_generation(): void
    {
        $sources = $this->createSources(1, 0, false);

        $this->expectException(ValidationException::class);
        app(InvoiceService::class)->create($sources['po'], $this->invoicePayload($sources), $this->admin->idpetugas);
    }

    public function test_withholding_tax_is_charged_on_service_lines_only(): void
    {
        $sources = $this->createSources();

        $invoice = app(InvoiceService::class)->create($sources['po'], [
            'date' => today()->toDateString(),
            'items' => [
                ['source_type' => 'surat_jalan', 'source_id' => $sources['surat_detail']->id, 'qty' => 2],
                ['source_type' => 'work_order', 'source_id' => $sources['work_detail']->id, 'qty' => 1],
            ],
            'kena_ppn' => true,
            'ppn_persen' => 11,
            'kena_pph' => true,
            'pph_persen' => 2,
        ], $this->admin->idpetugas);

        $this->assertSame(700000, (int) $invoice->subtotal);
        $this->assertSame(77000, (int) $invoice->ppn);
        $this->assertSame(9000, (int) $invoice->pph);
        $this->assertSame(768000, (int) $invoice->total);
        $this->assertTrue($invoice->kena_pph);
    }

    public function test_goods_only_invoice_never_carries_withholding_tax(): void
    {
        $sources = $this->createSources();

        $invoice = app(InvoiceService::class)->create($sources['po'], [
            ...$this->invoicePayload($sources),
            'kena_pph' => true,
            'pph_persen' => 2,
        ], $this->admin->idpetugas);

        $this->assertSame(0, (int) $invoice->pph);
        $this->assertFalse($invoice->kena_pph);
        $this->assertSame((int) $invoice->subtotal, (int) $invoice->total);
    }

    public function test_invoice_form_defaults_follow_the_configured_taxes(): void
    {
        config(['perusahaan.pajak.ppn_persen' => 11, 'perusahaan.pajak.pph_persen' => 2.5]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.invoice.create', $this->createSources()['po']))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/name="kena_ppn" value="1" checked/', $html);
        $this->assertMatchesRegularExpression('/name="kena_pph" value="1" checked/', $html);
        $this->assertStringContainsString('name="pph_persen" type="number" min="0" max="100" step="0.01" value="2.5"', $html);
    }

    public function test_withholding_tax_is_not_preselected_without_service_items(): void
    {
        $sources = $this->createSources();
        $sources['work_order']->update(['status' => WorkOrder::STATUS_DIBATALKAN]);

        $html = $this->actingAs($this->admin)
            ->get(route('admin.invoice.create', $sources['po']))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/name="kena_ppn" value="1" checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="kena_pph" value="1" checked/', $html);
    }

    /**
     * @return array{po: Po, surat_jalan: SuratJalan, surat_detail: DetailSuratJalan, work_order: WorkOrder, work_detail: DetailWorkOrder}
     */
    private function createSources(int $physicalQty = 2, int $serviceQty = 1, bool $withCustomerCode = true): array
    {
        $customerFactory = Customer::factory();

        if ($withCustomerCode) {
            $customerFactory = $customerFactory->withKodeSingkat('ABCD');
        }

        $customer = $customerFactory->create();
        $po = Po::factory()->create([
            'idcust' => $customer->idcust,
            'idpetugas' => $this->admin->idpetugas,
            'status' => Po::STATUS_DIPROSES,
            'term_of_payment' => '30 hari',
        ]);
        $physical = BarangJasa::factory()->fisik()->create(['price' => 125000]);
        $service = BarangJasa::factory()->jasa()->create(['price' => 450000]);
        $physicalPo = DetailPo::create([
            'idbarangjasa' => $physical->idbarangjasa,
            'pono' => $po->pono,
            'qty' => $physicalQty,
            'amount' => $physicalQty * 125000,
            'nama_barang' => 'Regulator fisik',
            'unit' => 'pcs',
            'harga_satuan' => 125000,
        ]);
        $servicePo = DetailPo::create([
            'idbarangjasa' => $service->idbarangjasa,
            'pono' => $po->pono,
            'qty' => max(1, $serviceQty),
            'amount' => max(1, $serviceQty) * 450000,
            'nama_barang' => 'Instalasi jasa',
            'unit' => 'paket',
            'harga_satuan' => 450000,
        ]);
        $suratJalan = SuratJalan::create([
            'nosuratjalan' => 'SJ/TEST/'.fake()->unique()->numerify('####'),
            'tgl' => today()->toDateString(),
            'idpetugas' => $this->admin->idpetugas,
            'pono' => $po->pono,
            'idcust' => $customer->idcust,
            'jenis' => SuratJalan::JENIS_PENGIRIMAN,
            'status' => SuratJalan::STATUS_DITERBITKAN,
        ]);
        $suratDetail = DetailSuratJalan::create([
            'nosuratjalan' => $suratJalan->nosuratjalan,
            'detail_po_id' => $physicalPo->id,
            'nama_barang' => 'Regulator fisik',
            'qty' => $physicalQty,
            'unit' => 'pcs',
        ]);
        $workOrder = WorkOrder::create([
            'nomor_wo' => 'WO/TEST/'.fake()->unique()->numerify('####'),
            'pono' => $po->pono,
            'idcust' => $customer->idcust,
            'tanggal_terbit' => today()->subDays(2)->toDateString(),
            'lokasi_pekerjaan' => 'Bekasi',
            'uraian_pekerjaan' => 'Instalasi',
            'status' => WorkOrder::STATUS_SELESAI,
            'tanggal_selesai' => today()->subDay()->toDateString(),
            'tanggal_bast' => today()->subDay()->toDateString(),
        ]);
        $workDetail = DetailWorkOrder::create([
            'nomor_wo' => $workOrder->nomor_wo,
            'detail_po_id' => $servicePo->id,
            'nama_barang' => 'Instalasi jasa',
            'qty' => max(1, $serviceQty),
        ]);

        return [
            'po' => $po,
            'surat_jalan' => $suratJalan,
            'surat_detail' => $suratDetail,
            'work_order' => $workOrder,
            'work_detail' => $workDetail,
        ];
    }

    /** @return array<string, mixed> */
    private function invoicePayload(array $sources): array
    {
        return [
            'date' => today()->toDateString(),
            'items' => [['source_type' => 'surat_jalan', 'source_id' => $sources['surat_detail']->id, 'qty' => 1]],
            'kena_ppn' => false,
            'kena_pph' => false,
        ];
    }
}
