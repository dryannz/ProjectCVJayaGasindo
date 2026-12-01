<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DetailInvoice;
use App\Models\DetailPo;
use App\Models\DetailQuotation;
use App\Models\DetailSuratJalan;
use App\Models\DetailWorkOrder;
use App\Models\Invoice;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use App\Services\Pdf\PdfDocumentFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_every_pdf_route(): void
    {
        $documents = $this->documents();

        foreach ($this->adminPdfRoutes($documents) as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }

        $this->get(route('teknisi.work-order.pdf', $documents['workOrder']))
            ->assertRedirect(route('login'));
    }

    public function test_admin_can_download_each_pdf_as_a_pdf_attachment(): void
    {
        $documents = $this->documents();

        foreach ($this->adminPdfRoutes($documents) as $route) {
            $response = $this->actingAs($documents['admin'])->get($route);

            $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_pdf_view_query_streams_an_inline_pdf(): void
    {
        $documents = $this->documents();

        $response = $this->actingAs($documents['admin'])->get(route('admin.invoice.pdf', [
            'invoice' => $documents['invoice'],
            'tampil' => 1,
        ]));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=Invoice-INV-TEST-0001.pdf');
    }

    public function test_non_admin_roles_are_denied_admin_pdf_routes(): void
    {
        $documents = $this->documents();

        foreach (['teknisi', 'pimpinan'] as $role) {
            $petugas = Petugas::factory()->create(['role' => $role]);

            $this->actingAs($petugas)
                ->get(route('admin.invoice.pdf', $documents['invoice']))
                ->assertForbidden();
        }
    }

    public function test_technician_can_access_only_an_assigned_work_order_pdf(): void
    {
        $documents = $this->documents();
        $otherTechnician = Petugas::factory()->teknisi()->create();

        $this->actingAs($documents['technician'])
            ->get(route('teknisi.work-order.pdf', $documents['workOrder']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($otherTechnician)
            ->get(route('teknisi.work-order.pdf', $documents['workOrder']))
            ->assertNotFound();

        $this->actingAs($documents['admin'])
            ->get(route('teknisi.work-order.pdf', $documents['workOrder']))
            ->assertForbidden();
    }

    public function test_factory_preserves_draft_watermark_and_operational_documents_hide_prices(): void
    {
        $documents = $this->documents();
        $factory = app(PdfDocumentFactory::class);

        $quotationDocument = $factory->quotation($documents['quotation']);
        $this->assertSame('DRAF', $quotationDocument->watermark());

        $invoiceDocument = $factory->invoice($documents['invoice']);
        $invoiceHtml = view($invoiceDocument->view(), $invoiceDocument->viewData())->render();
        $this->assertStringContainsString('Rp 1.234.567', $invoiceHtml);

        $workOrderDocument = $factory->workOrder($documents['workOrder']);
        $workOrderHtml = view($workOrderDocument->view(), $workOrderDocument->viewData())->render();
        $this->assertStringNotContainsString('Unit Price (Rp)', $workOrderHtml);
        $this->assertStringNotContainsString('Amount (Rp)', $workOrderHtml);
        $this->assertStringNotContainsString('Rp ', $workOrderHtml);

        $deliveryNoteDocument = $factory->deliveryNote($documents['suratJalan']);
        $deliveryNoteHtml = view($deliveryNoteDocument->view(), $deliveryNoteDocument->viewData())->render();
        $this->assertStringNotContainsString('Unit Price (Rp)', $deliveryNoteHtml);
        $this->assertStringNotContainsString('Amount (Rp)', $deliveryNoteHtml);
        $this->assertStringNotContainsString('Rp ', $deliveryNoteHtml);
    }

    public function test_work_order_with_more_than_thirty_rows_still_renders(): void
    {
        $documents = $this->documents();

        for ($index = 2; $index <= 31; $index++) {
            $detailPo = DetailPo::create([
                'pono' => $documents['po']->pono,
                'qty' => 1,
                'amount' => 1000,
                'nama_barang' => 'Item pekerjaan '.$index,
                'unit' => 'paket',
                'harga_satuan' => 1000,
            ]);
            DetailWorkOrder::create([
                'nomor_wo' => $documents['workOrder']->nomor_wo,
                'detail_po_id' => $detailPo->id,
                'nama_barang' => 'Item pekerjaan '.$index,
                'qty' => 1,
            ]);
        }

        $response = $this->actingAs($documents['admin'])
            ->get(route('admin.work-order.pdf', $documents['workOrder']));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_pdf_still_renders_when_configured_images_are_missing(): void
    {
        $documents = $this->documents();
        config([
            'perusahaan.logo' => '[ISI: Logo perusahaan]',
            'perusahaan.cap' => '[ISI: Cap perusahaan]',
            'perusahaan.tanda_tangan' => '[ISI: Tanda tangan perusahaan]',
        ]);

        $this->actingAs($documents['admin'])
            ->get(route('admin.quotation.pdf', $documents['quotation']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * @param  array<string, mixed>  $documents
     * @return array<int, string>
     */
    private function adminPdfRoutes(array $documents): array
    {
        return [
            route('admin.quotation.pdf', $documents['quotation']),
            route('admin.po.pdf', $documents['po']),
            route('admin.surat-jalan.pdf', $documents['suratJalan']),
            route('admin.work-order.pdf', $documents['workOrder']),
            route('admin.invoice.pdf', $documents['invoice']),
        ];
    }

    /**
     * @return array{admin: Petugas, technician: Petugas, quotation: Quotation, po: Po, workOrder: WorkOrder, suratJalan: SuratJalan, invoice: Invoice}
     */
    private function documents(): array
    {
        $admin = Petugas::factory()->create(['role' => 'admin_sales']);
        $technician = Petugas::factory()->teknisi()->create();
        $customer = Customer::factory()->create([
            'nama_pt' => 'PT Dokumen PDF',
            'alamat_pt' => 'Jl. Industri No. 10, Bekasi',
            'pic' => 'Rina Penguji',
        ]);

        $quotation = Quotation::factory()
            ->for($customer, 'customer')
            ->for($admin, 'petugas')
            ->create([
                'nomor_quotation' => 'QT/TEST/0001',
                'tanggal' => '2026-11-20',
                'berlaku_sampai' => '2026-12-20',
                'status' => Quotation::STATUS_DRAFT,
                'syarat' => "Pembayaran 30 hari\nBarang dikirim setelah konfirmasi.",
                'subtotal' => 1234567,
                'total' => 1234567,
            ]);
        DetailQuotation::create([
            'quotation_id' => $quotation->id,
            'nama_barang' => 'Jasa instalasi gas',
            'tipe' => 'jasa',
            'ukuran' => null,
            'unit' => 'paket',
            'qty' => 1,
            'harga_satuan' => 1234567,
            'jumlah' => 1234567,
        ]);

        $po = Po::factory()
            ->for($customer, 'customer')
            ->for($admin, 'petugas')
            ->create([
                'pono' => 'PO/2026/11/0001',
                'tgl_order' => '2026-11-21',
                'schedule_delivery' => '2026-11-28',
                'status' => Po::STATUS_DIPROSES,
                'project_name' => 'Proyek PDF',
                'project_location' => 'Bekasi',
                'subtotal' => 1234567,
                'total' => 1234567,
            ]);
        $detailPo = DetailPo::create([
            'pono' => $po->pono,
            'qty' => 1,
            'amount' => 1234567,
            'nama_barang' => 'Jasa instalasi gas',
            'unit' => 'paket',
            'harga_satuan' => 1234567,
        ]);

        $workOrder = WorkOrder::create([
            'nomor_wo' => 'WO/TEST/0001',
            'pono' => $po->pono,
            'idcust' => $customer->idcust,
            'tanggal_terbit' => '2026-11-22',
            'lokasi_pekerjaan' => 'Bekasi',
            'uraian_pekerjaan' => 'Instalasi dan pengujian jalur gas.',
            'idpetugas' => $technician->idpetugas,
            'status' => WorkOrder::STATUS_DITUGASKAN,
        ]);
        DetailWorkOrder::create([
            'nomor_wo' => $workOrder->nomor_wo,
            'detail_po_id' => $detailPo->id,
            'nama_barang' => 'Jasa instalasi gas',
            'qty' => 1,
        ]);

        $suratJalan = SuratJalan::create([
            'nosuratjalan' => 'SJ/TEST/0001',
            'tgl' => '2026-11-23',
            'idpetugas' => $admin->idpetugas,
            'pono' => $po->pono,
            'idcust' => $customer->idcust,
            'attn' => $customer->pic,
            'rev' => 'Rev - 00',
            'jenis' => SuratJalan::JENIS_PENGIRIMAN,
            'status' => SuratJalan::STATUS_DITERBITKAN,
        ]);
        DetailSuratJalan::create([
            'nosuratjalan' => $suratJalan->nosuratjalan,
            'detail_po_id' => $detailPo->id,
            'nama_barang' => 'Jasa instalasi gas',
            'qty' => 1,
            'unit' => 'paket',
        ]);

        $invoice = Invoice::create([
            'invno' => 'INV/TEST/0001',
            'idpetugas' => $admin->idpetugas,
            'date' => '2026-11-24',
            'jatuh_tempo' => '2026-12-24',
            'location' => 'Bekasi',
            'project' => 'Proyek PDF',
            'attn' => $customer->pic,
            'rev' => 'Rev- 00',
            'subtotal' => 1234567,
            'discount' => 0,
            'diskon_persen' => 0,
            'kena_ppn' => false,
            'ppn_persen' => 0,
            'ppn' => 0,
            'kena_pph' => false,
            'pph_persen' => 0,
            'pph' => 0,
            'pono' => $po->pono,
            'total' => 1234567,
            'status_bayar' => Invoice::STATUS_BELUM_LUNAS,
            'syarat_pembayaran' => '30 hari',
        ]);
        DetailInvoice::create([
            'invno' => $invoice->invno,
            'detail_work_order_id' => $workOrder->details()->sole()->id,
            'nama_barang' => 'Jasa instalasi gas',
            'unit' => 'paket',
            'qty' => 1,
            'harga_satuan' => 1234567,
            'jumlah' => 1234567,
        ]);

        return compact('admin', 'technician', 'quotation', 'po', 'workOrder', 'suratJalan', 'invoice');
    }
}
