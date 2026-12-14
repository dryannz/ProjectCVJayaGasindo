<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Customer;
use App\Models\DetailPo;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\WorkOrder;
use App\Services\Pdf\PdfDocumentFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderJadwalTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Petugas::factory()->create(['role' => 'admin_sales']);
    }

    /** @return array{po: Po, data: array<string, mixed>} */
    private function formWorkOrder(): array
    {
        $customer = Customer::factory()->withKodeSingkat('ABCD')->create();
        $po = Po::factory()->diproses()->create(['idcust' => $customer->idcust]);
        $detail = DetailPo::factory()->create([
            'pono' => $po->pono,
            'idbarangjasa' => BarangJasa::factory()->jasa(),
            'qty' => 1,
        ]);

        return ['po' => $po, 'data' => [
            'tanggal_terbit' => '2026-12-14',
            'lokasi_pekerjaan' => 'Pabrik A',
            'uraian_pekerjaan' => 'Instalasi pipa.',
            'items' => [['detail_po_id' => $detail->id, 'qty' => 1]],
        ]];
    }

    public function test_schedule_is_saved_when_the_work_order_is_created(): void
    {
        ['po' => $po, 'data' => $data] = $this->formWorkOrder();

        $this->actingAs($this->admin)
            ->post(route('admin.work-order.store', $po), [...$data, 'jadwal' => '2026-12-20'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('2026-12-20', WorkOrder::query()->sole()->jadwal->toDateString());
    }

    public function test_work_order_can_be_created_before_a_date_is_agreed(): void
    {
        ['po' => $po, 'data' => $data] = $this->formWorkOrder();

        $this->actingAs($this->admin)
            ->post(route('admin.work-order.store', $po), [...$data, 'jadwal' => ''])
            ->assertSessionHasNoErrors();

        $workOrder = WorkOrder::query()->sole();
        $this->assertNull($workOrder->jadwal);
        $this->get(route('admin.work-order.show', $workOrder))->assertSee('Belum dijadwalkan');
    }

    public function test_schedule_before_the_issue_date_is_rejected(): void
    {
        ['po' => $po, 'data' => $data] = $this->formWorkOrder();

        $this->actingAs($this->admin)
            ->post(route('admin.work-order.store', $po), [...$data, 'jadwal' => '2026-12-13'])
            ->assertSessionHasErrors(['jadwal' => 'Jadwal pelaksanaan tidak boleh sebelum tanggal terbit.']);

        $this->assertDatabaseCount('work_order', 0);
    }

    public function test_admin_can_reschedule_and_clear_the_date(): void
    {
        ['po' => $po, 'data' => $data] = $this->formWorkOrder();
        $this->actingAs($this->admin)->post(route('admin.work-order.store', $po), [...$data, 'jadwal' => '2026-12-20']);
        $workOrder = WorkOrder::query()->sole();

        $this->get(route('admin.work-order.edit', $workOrder))->assertSee('name="jadwal" type="date" value="2026-12-20"', false);

        $this->put(route('admin.work-order.update', $workOrder), [...$data, 'jadwal' => '2026-12-22'])->assertSessionHasNoErrors();
        $this->assertSame('2026-12-22', $workOrder->fresh()->jadwal->toDateString());

        $this->put(route('admin.work-order.update', $workOrder), [...$data, 'jadwal' => ''])->assertSessionHasNoErrors();
        $this->assertNull($workOrder->fresh()->jadwal);
    }

    public function test_schedule_is_shown_to_admin_and_assigned_technician(): void
    {
        $teknisi = Petugas::factory()->teknisi()->create();
        $workOrder = WorkOrder::factory()->ditugaskan($teknisi)->create(['jadwal' => '2026-12-20']);
        $tanggal = $workOrder->jadwal->translatedFormat('d F Y');

        $this->actingAs($this->admin)->get(route('admin.work-order.show', $workOrder))->assertSeeText("Jadwal {$tanggal}");
        $this->get(route('admin.work-order.index'))->assertSeeText('Jadwal '.$workOrder->jadwal->locale('id')->translatedFormat('d M Y'));

        $this->actingAs($teknisi)->get(route('teknisi.work-order.show', $workOrder))->assertSeeText('Jadwal pelaksanaan')->assertSeeText($tanggal);
        $this->get(route('teknisi.work-order'))->assertSeeTextInOrder(['Jadwal', $workOrder->jadwal->translatedFormat('d M Y')]);
    }

    public function test_work_order_pdf_prints_the_schedule(): void
    {
        $document = app(PdfDocumentFactory::class)->workOrder(WorkOrder::factory()->create(['jadwal' => '2026-12-20']));

        $html = view($document->view(), $document->viewData())->render();

        $this->assertMatchesRegularExpression('~Jadwal</td><td class="titik">:</td><td>20 \w+ 2026</td>~', $html);
    }
}
