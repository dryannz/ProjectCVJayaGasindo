<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Customer;
use App\Models\DetailInvoice;
use App\Models\DetailPo;
use App\Models\Invoice;
use App\Models\Kategori;
use App\Models\Lead;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Dashboard\PimpinanDashboard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PimpinanDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const ZONA = 'Asia/Jakarta';

    public function test_empty_database_returns_zeroes_without_errors(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', self::ZONA));

        $hasil = app(PimpinanDashboard::class)->build(DashboardPeriod::preset(DashboardPeriod::BULAN_INI));

        $this->assertSame([
            'lead' => 0, 'quotation' => 0, 'po' => 0, 'surat_jalan' => 0, 'invoice' => 0, 'nilai_tagihan' => 0, 'nilai_penerimaan' => 0,
        ], $hasil['ringkasan']);
        $this->assertSame(0, $hasil['piutang']['nilai']);
        $this->assertSame(0, $hasil['piutang']['lewat_jatuh_tempo_jumlah']);
        $this->assertTrue($hasil['piutang']['terbesar_lewat_jatuh_tempo']->isEmpty());
        $this->assertSame([0, 0, 0, 0], array_column($hasil['corong'], 'jumlah'));
        $this->assertSame([null, null, null, null], array_column($hasil['corong'], 'konversi'));
        $this->assertCount(6, $hasil['tren']);
        $this->assertSame([0, 0, 0, 0, 0, 0], array_column($hasil['tren'], 'nilai_tagihan'));
        $this->assertTrue($hasil['top_customer']->isEmpty());
        $this->assertTrue($hasil['top_produk']->isEmpty());
        $this->assertTrue($hasil['penjualan_per_kategori']->isEmpty());
        $this->assertSame(['total_fisik_aktif' => 0, 'menipis' => 0, 'habis' => 0], $hasil['stok']['ringkasan']);
    }

    public function test_summary_counts_documents_in_period_and_skips_cancelled_ones(): void
    {
        $periode = $this->desember2026();

        Lead::factory()->count(2)->create(['created_at' => $this->wib('2026-12-03 09:00')]);
        Lead::factory()->status(Lead::STATUS_BATAL)->create(['created_at' => $this->wib('2026-12-03 09:00')]);
        Lead::factory()->create(['created_at' => $this->wib('2026-11-30 09:00')]);

        Quotation::factory()->terkirim()->create(['tanggal' => '2026-12-02']);
        Quotation::factory()->status(Quotation::STATUS_DISETUJUI)->create(['tanggal' => '2026-12-31']);
        Quotation::factory()->create(['tanggal' => '2026-12-05']);
        Quotation::factory()->terkirim()->create(['tanggal' => '2027-01-01']);

        Po::factory()->diproses()->create(['tgl_order' => '2026-12-04']);
        Po::factory()->create(['tgl_order' => '2026-12-31']);
        Po::factory()->create(['tgl_order' => '2026-12-10', 'status' => Po::STATUS_BATAL]);

        // Surat Jalan dan Invoice memakai PO bulan Oktober agar tidak ikut terhitung sebagai PO Desember.
        $poOktober = Po::factory()->diproses()->create(['tgl_order' => '2026-10-01']);

        SuratJalan::factory()->forPo($poOktober)->diterbitkan()->create(['tgl' => '2026-12-05']);
        SuratJalan::factory()->forPo($poOktober)->diterima()->create(['tgl' => '2026-12-06']);
        SuratJalan::factory()->forPo($poOktober)->create(['tgl' => '2026-12-07']);
        SuratJalan::factory()->forPo($poOktober)->dibatalkan()->create(['tgl' => '2026-12-08']);

        $this->invoice(['pono' => $poOktober->pono, 'date' => '2026-12-05', 'total' => 3_000_000, 'status_bayar' => Invoice::STATUS_LUNAS, 'tgl_lunas' => '2026-12-10']);
        $this->invoice(['pono' => $poOktober->pono, 'date' => '2026-12-08', 'total' => 2_000_000]);
        $this->invoice(['pono' => $poOktober->pono, 'date' => '2026-12-09', 'total' => 9_000_000, 'dibatalkan_at' => now()]);
        $this->invoice(['pono' => $poOktober->pono, 'date' => '2026-11-25', 'total' => 4_000_000, 'status_bayar' => Invoice::STATUS_LUNAS, 'tgl_lunas' => '2026-12-02']);
        $this->invoice(['pono' => $poOktober->pono, 'date' => '2026-12-01', 'total' => 500_000, 'status_bayar' => Invoice::STATUS_LUNAS, 'tgl_lunas' => '2026-12-03', 'dibatalkan_at' => now()]);

        $ringkasan = app(PimpinanDashboard::class)->build($periode)['ringkasan'];

        $this->assertSame([
            'lead' => 2,
            'quotation' => 2,
            'po' => 2,
            'surat_jalan' => 2,
            'invoice' => 2,
            'nilai_tagihan' => 5_000_000,
            'nilai_penerimaan' => 7_000_000,
        ], $ringkasan);
    }

    public function test_month_boundaries_follow_jakarta_time_for_timestamp_columns(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-01 03:00:00', self::ZONA));

        Lead::factory()->create(['created_at' => $this->wib('2026-12-31 23:30')]);
        Lead::factory()->create(['created_at' => $this->wib('2026-12-31 23:59')]);
        Lead::factory()->create(['created_at' => $this->wib('2027-01-01 00:30')]);
        $this->invoice(['date' => '2026-12-31', 'total' => 1_000_000]);

        $desember = app(PimpinanDashboard::class)->build(DashboardPeriod::preset(DashboardPeriod::BULAN_LALU))['ringkasan'];
        $januari = app(PimpinanDashboard::class)->build(DashboardPeriod::preset(DashboardPeriod::BULAN_INI))['ringkasan'];

        $this->assertSame(2, $desember['lead']);
        $this->assertSame(1_000_000, $desember['nilai_tagihan']);
        $this->assertSame(1, $januari['lead']);
        $this->assertSame(0, $januari['nilai_tagihan']);
    }

    public function test_receivables_are_a_position_as_of_today_with_the_largest_overdue_invoices(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', self::ZONA));

        $customer = Customer::factory()->create(['nama_pt' => 'PT Gas Sejahtera']);
        $this->invoice(['invno' => 'INV/LAMA', 'date' => '2026-10-01', 'jatuh_tempo' => '2026-12-01', 'total' => 700_000], $customer);
        $this->invoice(['invno' => 'INV/BESAR', 'date' => '2026-11-10', 'jatuh_tempo' => '2026-12-10', 'total' => 2_000_000], $customer);
        $this->invoice(['invno' => 'INV/HARI-INI', 'date' => '2026-11-15', 'jatuh_tempo' => '2026-12-15', 'total' => 1_500_000]);
        $this->invoice(['date' => '2026-11-01', 'jatuh_tempo' => '2026-11-15', 'total' => 900_000, 'status_bayar' => Invoice::STATUS_LUNAS, 'tgl_lunas' => '2026-11-20']);
        $this->invoice(['date' => '2026-11-01', 'jatuh_tempo' => '2026-11-15', 'total' => 5_000_000, 'dibatalkan_at' => now()]);

        // Periode tidak memengaruhi posisi piutang.
        $piutang = app(PimpinanDashboard::class)->build(DashboardPeriod::preset(DashboardPeriod::BULAN_LALU))['piutang'];

        $this->assertSame(4_200_000, $piutang['nilai']);
        $this->assertSame(3, $piutang['jumlah']);
        $this->assertSame(2_700_000, $piutang['lewat_jatuh_tempo_nilai']);
        $this->assertSame(2, $piutang['lewat_jatuh_tempo_jumlah']);
        $this->assertSame(
            [
                ['invno' => 'INV/BESAR', 'customer' => 'PT Gas Sejahtera', 'nilai' => 2_000_000, 'hari_terlambat' => 5],
                ['invno' => 'INV/LAMA', 'customer' => 'PT Gas Sejahtera', 'nilai' => 700_000, 'hari_terlambat' => 14],
            ],
            $piutang['terbesar_lewat_jatuh_tempo']->map(fn (array $baris): array => array_diff_key($baris, ['jatuh_tempo' => true]))->all(),
        );
    }

    public function test_overdue_list_is_limited_to_five_invoices(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', self::ZONA));

        foreach ([100, 200, 300, 400, 500, 600] as $ribuan) {
            $this->invoice(['date' => '2026-11-01', 'jatuh_tempo' => '2026-12-01', 'total' => $ribuan * 1000]);
        }

        $daftar = app(PimpinanDashboard::class)->piutang(DashboardPeriod::hariIni())['terbesar_lewat_jatuh_tempo'];

        $this->assertSame([600_000, 500_000, 400_000, 300_000, 200_000], $daftar->pluck('nilai')->all());
    }

    public function test_funnel_follows_linked_documents_of_leads_from_the_period(): void
    {
        $periode = $this->desember2026();
        $diPeriode = ['created_at' => $this->wib('2026-12-02 10:00')];

        $leadSampaiInvoice = Lead::factory()->create($diPeriode);
        $poLengkap = $this->poDariQuotation(Quotation::factory()->terkirim()->create(['lead_id' => $leadSampaiInvoice->id]));
        $this->invoice(['pono' => $poLengkap->pono]);

        $leadSampaiPo = Lead::factory()->create($diPeriode);
        $poTanpaInvoice = $this->poDariQuotation(Quotation::factory()->status(Quotation::STATUS_DISETUJUI)->create(['lead_id' => $leadSampaiPo->id]));
        $this->invoice(['pono' => $poTanpaInvoice->pono, 'dibatalkan_at' => now()]);

        $leadPoBatal = Lead::factory()->create($diPeriode);
        $this->poDariQuotation(Quotation::factory()->terkirim()->create(['lead_id' => $leadPoBatal->id]), Po::STATUS_BATAL);

        $leadQuotationDraf = Lead::factory()->create($diPeriode);
        Quotation::factory()->create(['lead_id' => $leadQuotationDraf->id]);

        Lead::factory()->create($diPeriode);
        Lead::factory()->status(Lead::STATUS_BATAL)->create($diPeriode);

        $leadNovember = Lead::factory()->create(['created_at' => $this->wib('2026-11-20 10:00')]);
        $this->invoice(['pono' => $this->poDariQuotation(Quotation::factory()->terkirim()->create(['lead_id' => $leadNovember->id]))->pono]);

        $corong = app(PimpinanDashboard::class)->build($periode)['corong'];

        $this->assertSame([5, 3, 2, 1], array_column($corong, 'jumlah'));
        $this->assertSame([null, 60, 67, 50], array_column($corong, 'konversi'));
    }

    public function test_six_month_trend_groups_leads_and_billing_by_jakarta_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', self::ZONA));

        Lead::factory()->create(['created_at' => $this->wib('2026-07-01 00:10')]);
        Lead::factory()->create(['created_at' => $this->wib('2026-06-30 23:50')]);
        Lead::factory()->count(2)->create(['created_at' => $this->wib('2026-12-14 08:00')]);
        Lead::factory()->status(Lead::STATUS_BATAL)->create(['created_at' => $this->wib('2026-12-14 08:00')]);
        $this->invoice(['date' => '2026-11-25', 'total' => 4_000_000]);
        $this->invoice(['date' => '2026-11-01', 'total' => 700_000]);
        $this->invoice(['date' => '2026-12-05', 'total' => 1_250_000]);
        $this->invoice(['date' => '2026-12-06', 'total' => 3_000_000, 'dibatalkan_at' => now()]);
        $this->invoice(['date' => '2026-06-30', 'total' => 8_000_000]);

        $tren = app(PimpinanDashboard::class)->build(DashboardPeriod::preset(DashboardPeriod::BULAN_INI))['tren'];

        $this->assertSame(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'], array_column($tren, 'kunci'));
        $this->assertSame([1, 0, 0, 0, 0, 2], array_column($tren, 'lead'));
        $this->assertSame([0, 0, 0, 0, 4_700_000, 1_250_000], array_column($tren, 'nilai_tagihan'));
    }

    public function test_top_customers_rank_billing_in_period(): void
    {
        $periode = $this->desember2026();

        $pelangganBesar = Customer::factory()->create(['nama_pt' => 'PT Besar']);
        $pelangganKecil = Customer::factory()->create(['nama_pt' => 'PT Kecil']);
        $pelangganBatal = Customer::factory()->create(['nama_pt' => 'PT Batal']);

        $this->invoice(['date' => '2026-12-02', 'total' => 3_000_000], $pelangganBesar);
        $this->invoice(['date' => '2026-12-03', 'total' => 2_000_000], $pelangganBesar);
        $this->invoice(['date' => '2026-12-04', 'total' => 1_500_000], $pelangganKecil);
        $this->invoice(['date' => '2026-11-30', 'total' => 9_000_000], $pelangganKecil);
        $this->invoice(['date' => '2026-12-04', 'total' => 9_000_000, 'dibatalkan_at' => now()], $pelangganBatal);

        $top = app(PimpinanDashboard::class)->build($periode)['top_customer'];

        $this->assertSame([
            ['nama' => 'PT Besar', 'jumlah_invoice' => 2, 'nilai' => 5_000_000],
            ['nama' => 'PT Kecil', 'jumlah_invoice' => 1, 'nilai' => 1_500_000],
        ], $top->all());
    }

    public function test_top_products_rank_invoice_line_values_in_period(): void
    {
        $periode = $this->desember2026();

        $regulator = BarangJasa::factory()->create(['nama_barang' => 'Regulator Oksigen']);
        $instalasi = BarangJasa::factory()->jasa()->create(['nama_barang' => 'Instalasi Pipa Gas']);

        $invoiceDesember = $this->invoice(['date' => '2026-12-05']);
        $this->baris($invoiceDesember, $regulator, 2, 1_500_000);
        $this->baris($invoiceDesember, $instalasi, 1, 2_000_000);
        $this->baris($this->invoice(['date' => '2026-12-09']), $regulator, 1, 750_000);
        $this->baris($this->invoice(['date' => '2026-12-09', 'dibatalkan_at' => now()]), $instalasi, 5, 10_000_000);
        $this->baris($this->invoice(['date' => '2026-11-09']), $instalasi, 5, 10_000_000);

        $top = app(PimpinanDashboard::class)->build($periode)['top_produk'];

        $this->assertSame([
            ['nama' => 'Regulator Oksigen', 'qty' => 3, 'nilai' => 2_250_000],
            ['nama' => 'Instalasi Pipa Gas', 'qty' => 1, 'nilai' => 2_000_000],
        ], $top->all());
    }

    public function test_sales_are_totalled_per_category_from_invoice_lines(): void
    {
        $periode = $this->desember2026();
        $gas = Kategori::factory()->create(['nama' => 'Gas Industri']);
        $jasa = Kategori::factory()->create(['nama' => 'Jasa Instalasi']);

        $oksigen = BarangJasa::factory()->create(['kategori_id' => $gas->id]);
        $nitrogen = BarangJasa::factory()->create(['kategori_id' => $gas->id]);
        $instalasi = BarangJasa::factory()->jasa()->create(['kategori_id' => $jasa->id]);

        $pertama = $this->invoice(['date' => '2026-12-05']);
        $this->baris($pertama, $oksigen, 2, 1_500_000);
        $this->baris($pertama, $instalasi, 1, 2_000_000);

        $kedua = $this->invoice(['date' => '2026-12-09']);
        $this->baris($kedua, $nitrogen, 3, 4_500_000);
        $this->baris($kedua, $instalasi, 1, 2_000_000);

        $penjualan = app(PimpinanDashboard::class)->build($periode)['penjualan_per_kategori'];

        $this->assertSame([
            ['nama' => 'Gas Industri', 'qty' => 5, 'nilai' => 6_000_000, 'persen' => 60],
            ['nama' => 'Jasa Instalasi', 'qty' => 2, 'nilai' => 4_000_000, 'persen' => 40],
        ], $penjualan->all());
    }

    public function test_category_sales_put_items_without_a_category_under_lainnya(): void
    {
        $periode = $this->desember2026();
        $invoice = $this->invoice(['date' => '2026-12-05']);

        $this->baris($invoice, BarangJasa::factory()->create(['kategori_id' => null]), 2, 600_000);
        DetailInvoice::factory()->create(['invno' => $invoice->invno, 'detail_po_id' => null, 'qty' => 1, 'jumlah' => 400_000]);

        $penjualan = app(PimpinanDashboard::class)->penjualanPerKategori($periode);

        $this->assertSame([
            ['nama' => 'Lainnya', 'qty' => 3, 'nilai' => 1_000_000, 'persen' => 100],
        ], $penjualan->all());
    }

    public function test_category_sales_skip_cancelled_invoices_and_follow_the_period(): void
    {
        $this->desember2026();
        $kategori = Kategori::factory()->create(['nama' => 'Gas Media']);
        $produk = BarangJasa::factory()->create(['kategori_id' => $kategori->id]);

        $this->baris($this->invoice(['date' => '2026-12-01']), $produk, 1, 1_000_000);
        $this->baris($this->invoice(['date' => '2026-12-09', 'dibatalkan_at' => now()]), $produk, 5, 9_000_000);
        $this->baris($this->invoice(['date' => '2026-11-30']), $produk, 2, 3_000_000);

        $dashboard = app(PimpinanDashboard::class);
        $bulanIni = $dashboard->penjualanPerKategori(DashboardPeriod::preset(DashboardPeriod::BULAN_INI));
        $bulanLalu = $dashboard->penjualanPerKategori(DashboardPeriod::preset(DashboardPeriod::BULAN_LALU));

        $this->assertSame([['nama' => 'Gas Media', 'qty' => 1, 'nilai' => 1_000_000, 'persen' => 100]], $bulanIni->all());
        $this->assertSame([['nama' => 'Gas Media', 'qty' => 2, 'nilai' => 3_000_000, 'persen' => 100]], $bulanLalu->all());
    }

    public function test_dashboard_page_shows_sales_per_category(): void
    {
        $this->desember2026();
        $kategori = Kategori::factory()->create(['nama' => 'Gas Industri']);
        $this->baris($this->invoice(['date' => '2026-12-05']), BarangJasa::factory()->create(['kategori_id' => $kategori->id]), 2, 1_500_000);

        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Penjualan per kategori', 'Gas Industri', '100% · qty 2', '>Kategori</th>', 'Rp 1.500.000 (100%, qty 2)'], false);
    }

    public function test_work_orders_are_counted_per_status_with_cancellations_separate(): void
    {
        $periode = $this->desember2026();

        $po = Po::factory()->diproses()->create();
        $milikPo = ['pono' => $po->pono, 'idcust' => $po->idcust];

        WorkOrder::factory()->count(2)->create([...$milikPo, 'tanggal_terbit' => '2026-12-01']);
        WorkOrder::factory()->ditugaskan()->create([...$milikPo, 'tanggal_terbit' => '2026-12-31']);
        WorkOrder::factory()->create([...$milikPo, 'tanggal_terbit' => '2026-12-10', 'status' => WorkOrder::STATUS_DIBATALKAN]);
        WorkOrder::factory()->create([...$milikPo, 'tanggal_terbit' => '2026-11-30', 'status' => WorkOrder::STATUS_SELESAI]);

        $workOrder = app(PimpinanDashboard::class)->build($periode)['work_order'];

        $this->assertSame(['menunggu' => 2, 'ditugaskan' => 1, 'dikerjakan' => 0, 'selesai' => 0], $workOrder['per_status']);
        $this->assertSame(1, $workOrder['dibatalkan']);
    }

    public function test_stock_table_lists_active_physical_products_at_or_below_the_threshold(): void
    {
        config(['inventory.low_stock_threshold' => 5]);
        $kategori = Kategori::factory()->create(['nama' => 'Gas Industri']);

        BarangJasa::factory()->create(['nama_barang' => 'Aman', 'stok' => 6]);
        BarangJasa::factory()->create(['nama_barang' => 'Batas', 'stok' => 5]);
        BarangJasa::factory()->create(['nama_barang' => 'Tipis', 'stok' => 3, 'kategori_id' => $kategori->id]);
        BarangJasa::factory()->habis()->create(['nama_barang' => 'Kosong']);
        BarangJasa::factory()->create(['nama_barang' => 'Belum diisi', 'stok' => null]);
        BarangJasa::factory()->habis()->nonaktif()->create(['nama_barang' => 'Nonaktif']);
        BarangJasa::factory()->jasa()->create(['nama_barang' => 'Jasa']);

        $stok = app(PimpinanDashboard::class)->build($this->desember2026())['stok'];

        $this->assertSame(['total_fisik_aktif' => 5, 'menipis' => 2, 'habis' => 2], $stok['ringkasan']);
        $this->assertSame(['Belum diisi', 'Kosong', 'Tipis', 'Batas'], $stok['daftar']->pluck('nama_barang')->all());
        $this->assertSame(['Habis', 'Habis', 'Menipis', 'Menipis'], $stok['daftar']->pluck('status')->all());
        $this->assertSame('Gas Industri', $stok['daftar'][2]['kategori']);
    }

    public function test_stock_figures_use_each_product_minimum_stock(): void
    {
        config(['inventory.low_stock_threshold' => 5]);

        BarangJasa::factory()->create(['nama_barang' => 'Minimum Tinggi', 'stok' => 15, 'stok_minimum' => 20]);
        BarangJasa::factory()->create(['nama_barang' => 'Minimum Rendah', 'stok' => 4, 'stok_minimum' => 2]);
        BarangJasa::factory()->create(['nama_barang' => 'Minimum Nol', 'stok' => 1, 'stok_minimum' => 0]);
        BarangJasa::factory()->create(['nama_barang' => 'Bawaan', 'stok' => 5]);
        BarangJasa::factory()->habis()->create(['nama_barang' => 'Kosong', 'stok_minimum' => 0]);

        $stok = app(PimpinanDashboard::class)->build($this->desember2026())['stok'];

        $this->assertSame(['total_fisik_aktif' => 5, 'menipis' => 2, 'habis' => 1], $stok['ringkasan']);
        $this->assertSame(['Kosong', 'Bawaan', 'Minimum Tinggi'], $stok['daftar']->pluck('nama_barang')->all());
    }

    public function test_stock_table_shows_at_most_ten_products(): void
    {
        BarangJasa::factory()->habis()->count(12)->create();

        $stok = app(PimpinanDashboard::class)->build($this->desember2026())['stok'];

        $this->assertSame(12, $stok['ringkasan']['habis']);
        $this->assertCount(10, $stok['daftar']);
    }

    public function test_leads_are_split_by_request_type_for_the_period(): void
    {
        $periode = $this->desember2026();

        Lead::factory()->count(2)->create(['created_at' => $this->wib('2026-12-05 08:00'), 'jenis' => 'jasa']);
        Lead::factory()->create(['created_at' => $this->wib('2026-12-05 08:00')]);

        $perJenis = app(PimpinanDashboard::class)->build($periode)['lead_per_jenis'];

        $this->assertSame(['produk' => 1, 'jasa' => 2, 'campuran' => 0, 'kontak' => 0], $perJenis);
    }

    public function test_dashboard_page_shows_request_types_without_project_document_labels(): void
    {
        $this->desember2026();
        Lead::factory()->create(['created_at' => $this->wib('2026-12-05 08:00')]);

        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Corong penjualan', 'Jenis permintaan dari lead yang masuk', 'Tren bulanan'])
            ->assertDontSee('KPI-0')
            ->assertDontSee('Indikator PRD')
            ->assertDontSee('E-Catalog');
    }

    public function test_money_comes_first_and_only_dated_sections_repeat_a_date(): void
    {
        $this->desember2026();

        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan keuangan', 'Nilai tagihan', 'Nilai penerimaan', 'Piutang per 15 Desember 2026', 'Lead masuk', 'Invoice lewat jatuh tempo', 'Corong penjualan'])
            ->assertSee('1 Desember 2026 – 31 Desember 2026')
            ->assertDontSee('Periode 1 Desember 2026')
            ->assertSee('Per 15 Desember 2026')
            ->assertSee('6 bulan terakhir sampai 15 Desember 2026')
            ->assertSee('sama dengan atau di bawah stok minimum masing-masing produk')
            ->assertDontSee('Kembali ke bulan ini');
    }

    public function test_a_different_period_can_be_reset_to_this_month(): void
    {
        $this->desember2026();

        $this->actingAs(Petugas::factory()->create(['role' => 'pimpinan']))
            ->get(route('pimpinan.dashboard', ['periode' => 'bulan_lalu']))
            ->assertOk()
            ->assertSee('1 November 2026 – 30 November 2026')
            ->assertSee('Kembali ke bulan ini');
    }

    private function desember2026(): DashboardPeriod
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', self::ZONA));

        return DashboardPeriod::preset(DashboardPeriod::BULAN_INI);
    }

    /**
     * Waktu WIB yang disimpan dalam zona penyimpanan aplikasi (UTC).
     */
    private function wib(string $waktu): string
    {
        return CarbonImmutable::parse($waktu, self::ZONA)->utc()->format('Y-m-d H:i:s');
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function invoice(array $atribut = [], ?Customer $customer = null): Invoice
    {
        if (! array_key_exists('pono', $atribut)) {
            $atribut['pono'] = Po::factory()->diproses()->create([
                'idcust' => ($customer ?? Customer::factory()->create())->idcust,
            ])->pono;
        }

        return Invoice::factory()->create($atribut);
    }

    private function poDariQuotation(Quotation $quotation, string $status = Po::STATUS_DIPROSES): Po
    {
        return Po::factory()->create([
            'quotation_id' => $quotation->id,
            'idcust' => $quotation->idcust,
            'status' => $status,
        ]);
    }

    private function baris(Invoice $invoice, BarangJasa $produk, int $qty, int $jumlah): void
    {
        $detailPo = DetailPo::factory()->create([
            'pono' => $invoice->pono,
            'idbarangjasa' => $produk->idbarangjasa,
            'nama_barang' => $produk->nama_barang,
            'qty' => $qty,
            'harga_satuan' => intdiv($jumlah, $qty),
            'amount' => $jumlah,
        ]);

        DetailInvoice::factory()->create([
            'invno' => $invoice->invno,
            'detail_po_id' => $detailPo->id,
            'nama_barang' => $produk->nama_barang,
            'qty' => $qty,
            'harga_satuan' => intdiv($jumlah, $qty),
            'jumlah' => $jumlah,
        ]);
    }
}
