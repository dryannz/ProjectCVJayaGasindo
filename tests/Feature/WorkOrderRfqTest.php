<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Customer;
use App\Models\DetailPo;
use App\Models\DetailWorkOrder;
use App\Models\Lead;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\WorkOrder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderRfqTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Petugas::factory()->create(['role' => 'admin_sales']);
    }

    /**
     * PO berisi satu item jasa per isian, berasal dari lead RFQ lewat quotation.
     *
     * @param  array<string, array<string, mixed>>  $isian  Nama jasa => isian khusus pada lead.
     */
    private function poDariRfq(array $isian): Po
    {
        $lead = Lead::factory()->create();
        $customer = Customer::factory()->withKodeSingkat('ABCD')->create();
        $quotation = Quotation::factory()->create(['lead_id' => $lead->id, 'idcust' => $customer->idcust]);
        $po = Po::factory()->diproses()->create(['idcust' => $customer->idcust, 'quotation_id' => $quotation->id]);

        foreach ($isian as $nama => $kolom) {
            $jasa = BarangJasa::factory()->jasa()->create(['nama_barang' => $nama]);
            $lead->items()->create(['idbarangjasa' => $jasa->idbarangjasa, 'nama_barang' => $nama, 'tipe' => 'jasa', 'qty' => 1, ...$kolom]);
            DetailPo::factory()->create(['pono' => $po->pono, 'idbarangjasa' => $jasa->idbarangjasa, 'nama_barang' => $nama, 'qty' => 1]);
        }

        return $po;
    }

    /** @return array{lokasi_pekerjaan: string, uraian_pekerjaan: string, keluhan_tangki: string} */
    private function isiForm(string $url): array
    {
        $dokumen = new DOMDocument;
        @$dokumen->loadHTML('<?xml encoding="utf-8">'.$this->actingAs($this->admin)->get($url)->assertOk()->getContent());
        $xpath = new DOMXPath($dokumen);

        return [
            'lokasi_pekerjaan' => $xpath->evaluate('string(//input[@name="lokasi_pekerjaan"]/@value)'),
            'uraian_pekerjaan' => $xpath->evaluate('string(//textarea[@name="uraian_pekerjaan"])'),
            'keluhan_tangki' => $xpath->evaluate('string(//textarea[@name="keluhan_tangki"])'),
        ];
    }

    public function test_installation_address_fills_the_work_location(): void
    {
        $po = $this->poDariRfq(['Instalasi Pipa' => ['alamat_survey' => "Jl. Industri 1,\nCikarang"]]);

        $this->assertSame([
            'lokasi_pekerjaan' => 'Jl. Industri 1, Cikarang',
            'uraian_pekerjaan' => 'Instalasi Pipa: Alamat survey: Jl. Industri 1, Cikarang',
            'keluhan_tangki' => '',
        ], $this->isiForm(route('admin.work-order.create', $po)));
    }

    public function test_repair_pickup_fills_location_details_complaint_and_shows_photo(): void
    {
        $foto = str_repeat('c', 40).'.webp';
        $po = $this->poDariRfq(['Reparasi Tangki' => [
            'metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor di katup', 'alamat_penjemputan' => 'Gudang B', 'foto_tangki' => "tangki/{$foto}",
        ]]);

        $this->assertSame([
            'lokasi_pekerjaan' => 'Gudang B',
            'uraian_pekerjaan' => 'Reparasi Tangki: Metode penyerahan: Jemput Tangki ke Lokasi, Alamat penjemputan: Gudang B',
            'keluhan_tangki' => 'Bocor di katup',
        ], $this->isiForm(route('admin.work-order.create', $po)));

        $this->get(route('admin.work-order.create', $po))
            ->assertSee('Isian RFQ dari pemohon')
            ->assertSee('src="'.route('admin.leads.foto-tangki', [$po->quotation->lead, $foto]).'"', false);
    }

    public function test_repair_dropped_off_is_located_at_the_workshop(): void
    {
        $po = $this->poDariRfq(['Reparasi Tangki' => ['metode_penyerahan' => 'antar', 'keluhan' => 'Penyok']]);

        $this->assertSame('Bengkel (tangki diantar sendiri oleh pemohon)', $this->isiForm(route('admin.work-order.create', $po))['lokasi_pekerjaan']);
    }

    public function test_different_locations_are_left_for_the_admin_to_choose(): void
    {
        $po = $this->poDariRfq([
            'Instalasi Pipa' => ['alamat_survey' => 'Pabrik A'],
            'Reparasi Tangki' => ['metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor', 'alamat_penjemputan' => 'Gudang B'],
        ]);

        $isi = $this->isiForm(route('admin.work-order.create', $po));

        $this->assertSame('', $isi['lokasi_pekerjaan']);
        $this->assertStringContainsString('Pabrik A', $isi['uraian_pekerjaan']);
        $this->assertStringContainsString('Gudang B', $isi['uraian_pekerjaan']);
        $this->assertSame('Bocor', $isi['keluhan_tangki']);
        $this->get(route('admin.work-order.create', $po))->assertSee('Item punya lokasi berbeda.');
    }

    public function test_complaints_of_several_repairs_are_labelled_per_item(): void
    {
        $po = $this->poDariRfq([
            'Reparasi Tangki' => ['metode_penyerahan' => 'antar', 'keluhan' => 'Bocor'],
            'Cat Ulang Tangki' => ['metode_penyerahan' => 'antar', 'keluhan' => 'Cat mengelupas'],
        ]);

        $this->assertSame(
            "Reparasi Tangki: Bocor\nCat Ulang Tangki: Cat mengelupas",
            str_replace("\r\n", "\n", $this->isiForm(route('admin.work-order.create', $po))['keluhan_tangki']),
        );
    }

    public function test_address_longer_than_the_location_column_is_not_cut(): void
    {
        $alamat = str_repeat('Jalan Panjang ', 20).'Ujung';
        $po = $this->poDariRfq(['Instalasi Pipa' => ['alamat_survey' => $alamat]]);

        $isi = $this->isiForm(route('admin.work-order.create', $po));

        $this->assertSame('', $isi['lokasi_pekerjaan']);
        $this->assertStringContainsString($alamat, $isi['uraian_pekerjaan']);
        $this->get(route('admin.work-order.create', $po))->assertSee('Alamat lebih dari 255 karakter.');
    }

    public function test_items_already_on_another_work_order_are_not_copied_again(): void
    {
        $po = $this->poDariRfq([
            'Instalasi Pipa' => ['alamat_survey' => 'Pabrik A'],
            'Reparasi Tangki' => ['metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor', 'alamat_penjemputan' => 'Gudang B'],
        ]);
        $sudah = $po->details()->where('nama_barang', 'Instalasi Pipa')->sole();
        $workOrder = WorkOrder::factory()->create(['pono' => $po->pono, 'idcust' => $po->idcust]);
        DetailWorkOrder::factory()->create(['nomor_wo' => $workOrder->nomor_wo, 'detail_po_id' => $sudah->id, 'qty' => 1]);

        $isi = $this->isiForm(route('admin.work-order.create', $po));

        $this->assertSame('Gudang B', $isi['lokasi_pekerjaan']);
        $this->assertStringNotContainsString('Pabrik A', $isi['uraian_pekerjaan']);
    }

    public function test_po_without_rfq_lead_keeps_an_empty_form(): void
    {
        $po = Po::factory()->diproses()->create(['idcust' => Customer::factory()->withKodeSingkat('WXYZ')->create()->idcust]);
        $jasa = BarangJasa::factory()->jasa()->create();
        DetailPo::factory()->create(['pono' => $po->pono, 'idbarangjasa' => $jasa->idbarangjasa]);

        $this->assertSame(['lokasi_pekerjaan' => '', 'uraian_pekerjaan' => '', 'keluhan_tangki' => ''], $this->isiForm(route('admin.work-order.create', $po)));
        $this->get(route('admin.work-order.create', $po))->assertDontSee('Isian RFQ dari pemohon');
    }

    public function test_editing_a_work_order_shows_the_saved_values_not_the_rfq(): void
    {
        $po = $this->poDariRfq(['Instalasi Pipa' => ['alamat_survey' => 'Pabrik A']]);
        $workOrder = WorkOrder::factory()->create([
            'pono' => $po->pono, 'idcust' => $po->idcust,
            'lokasi_pekerjaan' => 'Lokasi hasil survei', 'uraian_pekerjaan' => 'Uraian admin', 'keluhan_tangki' => null,
        ]);

        $this->assertSame(
            ['lokasi_pekerjaan' => 'Lokasi hasil survei', 'uraian_pekerjaan' => 'Uraian admin', 'keluhan_tangki' => ''],
            $this->isiForm(route('admin.work-order.edit', $workOrder)),
        );
    }
}
