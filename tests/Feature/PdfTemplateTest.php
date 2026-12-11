<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Customer;
use App\Models\DetailPo;
use App\Models\DetailQuotation;
use App\Models\Invoice;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use App\Services\Pdf\PdfDocument;
use App\Services\Pdf\PdfDocumentFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PdfTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_follows_the_company_template(): void
    {
        $invoice = $this->invoice(['fisik']);

        $html = $this->html(app(PdfDocumentFactory::class)->invoice($invoice));

        foreach ([
            'CV. Mandiri Jaya Gasindo Engineering',
            'INVOICE PO NO: 260434',
            'Jatuh Tempo',
            'SUB TOTAL',
            'PPN 11%',
            '8.325.000',
            'TERBILANG #DELAPAN JUTA TIGA RATUS DUA PULUH LIMA RIBU RUPIAH#',
            '- Pembayaran 14 Hari setelah Invoice diterima',
            'Rek. Nomor : 156-00-1784248-7',
            '- NPWP : 0433.9168.9743.5000',
            'Bekasi, 10 September 2026',
            'Nabiila Azzahra',
        ] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }

        $this->assertStringNotContainsString('Discount', strip_tags($html));
        $this->assertStringNotContainsString('PPH', strip_tags($html));
    }

    /** @param array<int, string> $tipe */
    #[DataProvider('jenisInvoice')]
    public function test_invoice_heading_depends_on_what_was_sold(array $tipe, string $keterangan): void
    {
        $document = app(PdfDocumentFactory::class)->invoice($this->invoice($tipe));

        $this->assertStringStartsWith($keterangan, $document->viewData()['company']['description']);
    }

    /** @return array<string, array{array<int, string>, string}> */
    public static function jenisInvoice(): array
    {
        return [
            'hanya barang' => [['fisik', 'fisik'], 'Distributor gas'],
            'hanya jasa' => [['jasa'], 'General Supplier'],
            'campuran' => [['fisik', 'jasa'], 'General Supplier'],
        ];
    }

    public function test_delivery_note_follows_the_company_template(): void
    {
        $suratJalan = SuratJalan::factory()->create(['tgl' => '2026-04-09', 'jenis' => SuratJalan::JENIS_PENGIRIMAN]);

        $html = $this->html(app(PdfDocumentFactory::class)->deliveryNote($suratJalan));

        foreach (['DISTRIBUTOR : O2', 'SJ. Date', 'SJ. No', 'Mobil', 'Penerima :', 'Hormat Kami :', 'Sugeng Riyanto', '9 April 2026'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }

        $this->assertStringNotContainsString('Jenis dokumen', $html);
        $this->assertStringNotContainsString('Rp', strip_tags($html));
    }

    public function test_quotation_uses_the_company_form(): void
    {
        $quotation = Quotation::factory()->create(['tanggal' => '2026-04-09']);
        DetailQuotation::create([
            'quotation_id' => $quotation->id,
            'nama_barang' => 'Nitrogen Cair 35L',
            'tipe' => 'fisik',
            'unit' => 'Dewar',
            'qty' => 1,
            'harga_satuan' => 0,
            'jumlah' => 0,
        ]);

        $html = $this->html(app(PdfDocumentFactory::class)->quotation($quotation));

        $this->assertCompanyForm($html, ['PENAWARAN HARGA', 'Harga sesuai penawaran', 'Bekasi, 9 April 2026', 'Rek. Nomor', 'TERBILANG', 'Hormat kami,']);
    }

    public function test_purchase_order_uses_the_company_form(): void
    {
        $po = Po::factory()->create(['tgl_order' => '2026-04-09', 'term_of_payment' => '30 hari setelah invoice']);

        $html = $this->html(app(PdfDocumentFactory::class)->purchaseOrder($po));

        $this->assertCompanyForm($html, ['PURCHASE ORDER', 'PO Customer', '- 30 hari setelah invoice', 'Bekasi, 9 April 2026', 'Hormat kami,']);
        $this->assertStringNotContainsString('Rek. Nomor', $html);
    }

    public function test_work_order_uses_the_company_form_without_prices(): void
    {
        $workOrder = WorkOrder::factory()->create(['uraian_pekerjaan' => 'Perbaikan jalur gas']);

        $html = $this->html(app(PdfDocumentFactory::class)->workOrder($workOrder));

        $this->assertCompanyForm($html, ['WORK ORDER', 'Perbaikan jalur gas', 'Teknisi :', 'Belum ditugaskan', 'Hormat Kami :']);
        $this->assertStringNotContainsString('Unit Price', $html);
        $this->assertStringNotContainsString('Rek. Nomor', $html);
    }

    /** @param array<int, string> $expected */
    private function assertCompanyForm(string $html, array $expected): void
    {
        foreach (['CV. Mandiri Jaya Gasindo Engineering', 'Kepada Yth :', 'class="grid"', ...$expected] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
    }

    /** @param array<int, string> $tipe */
    private function invoice(array $tipe): Invoice
    {
        $po = Po::factory()->for(Customer::factory(), 'customer')->create(['pono' => '260434']);

        foreach ($tipe as $satu) {
            DetailPo::create([
                'idbarangjasa' => BarangJasa::factory()->create(['tipe' => $satu])->idbarangjasa,
                'pono' => $po->pono,
                'qty' => 30,
                'amount' => 7500000,
                'nama_barang' => 'Gas CO2 berat 20 Kg',
                'unit' => 'Tbg',
                'harga_satuan' => 250000,
            ]);
        }

        return Invoice::factory()->create([
            'pono' => $po->pono,
            'date' => '2026-09-10',
            'jatuh_tempo' => '2026-09-24',
            'subtotal' => 7500000,
            'discount' => 0,
            'kena_ppn' => true,
            'ppn_persen' => 11,
            'ppn' => 825000,
            'kena_pph' => false,
            'pph' => 0,
            'total' => 8325000,
            'syarat_pembayaran' => 'Pembayaran 14 Hari setelah Invoice diterima',
        ]);
    }

    private function html(PdfDocument $document): string
    {
        return view($document->view(), $document->viewData())->render();
    }
}
