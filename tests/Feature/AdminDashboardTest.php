<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use App\Services\Dashboard\AdminDashboard;
use App\Services\Dashboard\DashboardPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'Asia/Jakarta'));
    }

    public function test_empty_database_returns_zero_follow_ups(): void
    {
        $hasil = app(AdminDashboard::class)->build(DashboardPeriod::preset(DashboardPeriod::BULAN_INI));

        $this->assertSame(0, array_sum(array_filter($hasil['tindak_lanjut'], 'is_int')));
        $this->assertTrue($hasil['tindak_lanjut']['po_tanpa_dokumen_daftar']->isEmpty());
        $this->assertTrue($hasil['aktivitas']->isEmpty());
        $this->assertSame(0, $hasil['ringkasan']['nilai_tagihan']);
        $this->assertTrue($hasil['stok']['daftar']->isEmpty());
    }

    public function test_follow_up_counts_leads_and_quotations_waiting_for_action(): void
    {
        Lead::factory()->count(2)->create();
        Lead::factory()->status(Lead::STATUS_DIHUBUNGI)->create();

        Quotation::factory()->create();
        Quotation::factory()->terkirim()->create(['berlaku_sampai' => '2026-12-20']);
        Quotation::factory()->terkirim()->create(['berlaku_sampai' => '2026-12-14']);
        Quotation::factory()->status(Quotation::STATUS_DISETUJUI)->create();

        $tugas = app(AdminDashboard::class)->tindakLanjut(DashboardPeriod::hariIni());

        $this->assertSame(2, $tugas['lead_baru']);
        $this->assertSame(1, $tugas['quotation_draft']);
        $this->assertSame(2, $tugas['quotation_terkirim']);
        $this->assertSame(1, $tugas['quotation_kadaluarsa']);
    }

    public function test_processed_po_needs_follow_up_only_without_an_active_delivery_note_or_work_order(): void
    {
        $poTanpaDokumen = Po::factory()->diproses()->create(['tgl_order' => '2026-12-01']);
        $poSuratJalanBatal = Po::factory()->diproses()->create(['tgl_order' => '2026-12-02']);
        SuratJalan::factory()->forPo($poSuratJalanBatal)->dibatalkan()->create();
        $poDenganSuratJalan = Po::factory()->diproses()->create();
        SuratJalan::factory()->forPo($poDenganSuratJalan)->create();
        $poDenganWorkOrder = Po::factory()->diproses()->create();
        WorkOrder::factory()->create(['pono' => $poDenganWorkOrder->pono, 'idcust' => $poDenganWorkOrder->idcust]);
        Po::factory()->create();
        Po::factory()->create(['status' => Po::STATUS_BATAL]);

        $tugas = app(AdminDashboard::class)->tindakLanjut(DashboardPeriod::hariIni());

        $this->assertSame(1, $tugas['po_draft']);
        $this->assertSame(2, $tugas['po_tanpa_dokumen']);
        $this->assertSame(
            [$poTanpaDokumen->pono, $poSuratJalanBatal->pono],
            $tugas['po_tanpa_dokumen_daftar']->pluck('pono')->all(),
        );
        $this->assertSame(1, $tugas['work_order_menunggu']);
        $this->assertSame(1, $tugas['surat_jalan_draft']);
        $this->assertSame(0, $tugas['surat_jalan_belum_diterima']);
    }

    public function test_follow_up_counts_unreceived_delivery_notes_and_overdue_invoices(): void
    {
        $po = Po::factory()->create(['status' => Po::STATUS_SELESAI]);
        SuratJalan::factory()->forPo($po)->diterbitkan()->count(2)->create();
        SuratJalan::factory()->forPo($po)->diterima()->create();

        $faktur = ['pono' => $po->pono, 'jatuh_tempo' => '2026-12-14'];
        Invoice::factory()->create([...$faktur, 'total' => 2_000_000]);
        Invoice::factory()->create([...$faktur, 'total' => 500_000]);
        Invoice::factory()->create([...$faktur, 'jatuh_tempo' => '2026-12-15']);
        Invoice::factory()->create([...$faktur, 'status_bayar' => Invoice::STATUS_LUNAS, 'tgl_lunas' => '2026-12-10']);
        Invoice::factory()->create([...$faktur, 'dibatalkan_at' => now()]);

        $tugas = app(AdminDashboard::class)->tindakLanjut(DashboardPeriod::hariIni());

        $this->assertSame(2, $tugas['surat_jalan_belum_diterima']);
        $this->assertSame(2, $tugas['invoice_lewat_jatuh_tempo']);
        $this->assertSame(2_500_000, $tugas['invoice_lewat_jatuh_tempo_nilai']);
    }

    public function test_recent_activity_lists_the_ten_latest_documents_across_modules(): void
    {
        foreach (range(1, 11) as $menit) {
            Lead::factory()->create([
                'kode' => sprintf('RFQ-%02d', $menit),
                'created_at' => now()->subHour()->addMinutes($menit),
                'updated_at' => now()->subHour()->addMinutes($menit),
            ]);
        }

        $quotation = Quotation::factory()->create([
            'nomor_quotation' => 'QT-TERBARU',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subMinute(),
        ]);

        $aktivitas = app(AdminDashboard::class)->aktivitasTerbaru();

        $this->assertCount(10, $aktivitas);
        $this->assertSame('QT-TERBARU', $aktivitas[0]['nomor']);
        $this->assertSame('Quotation', $aktivitas[0]['jenis']);
        $this->assertSame('Diperbarui', $aktivitas[0]['peristiwa']);
        $this->assertSame(route('admin.quotation.show', $quotation), $aktivitas[0]['url']);
        $this->assertSame('RFQ-11', $aktivitas[1]['nomor']);
        $this->assertSame('Dibuat', $aktivitas[1]['peristiwa']);
        $this->assertNotContains('RFQ-01', $aktivitas->pluck('nomor')->all());
        $this->assertNotContains('RFQ-02', $aktivitas->pluck('nomor')->all());
    }
}
