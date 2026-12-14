<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Petugas;
use App\Models\Po;
use App\Models\Quotation;
use App\Models\StokMutasi;
use App\Models\SuratJalan;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KodeUrlTest extends TestCase
{
    use RefreshDatabase;

    private const POLA_KODE = '/\A[a-z0-9]{26}\z/';

    private const MODUL = 'leads|quotation|po|surat-jalan|work-order|invoice|customer|petugas';

    private Petugas $admin;

    private Petugas $teknisi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Petugas::factory()->create(['role' => 'admin_sales']);
        $this->teknisi = Petugas::factory()->create(['role' => 'teknisi']);
    }

    /**
     * Satu rantai dokumen yang saling terhubung.
     *
     * @return array<string, Model>
     */
    private function rantaiDokumen(): array
    {
        $customer = Customer::factory()->withKodeSingkat()->create();
        $lead = Lead::factory()->create();
        $quotation = Quotation::factory()->create(['lead_id' => $lead->id, 'idcust' => $customer->idcust, 'idpetugas' => $this->admin->idpetugas]);
        $po = Po::factory()->diproses()->create(['quotation_id' => $quotation->id, 'idcust' => $customer->idcust, 'idpetugas' => $this->admin->idpetugas]);
        $suratJalan = SuratJalan::factory()->create(['pono' => $po->pono, 'idcust' => $customer->idcust, 'idpetugas' => $this->admin->idpetugas]);
        $workOrder = WorkOrder::factory()->create(['pono' => $po->pono, 'idcust' => $customer->idcust, 'idpetugas' => $this->teknisi->idpetugas]);
        $invoice = Invoice::factory()->create(['pono' => $po->pono, 'idpetugas' => $this->admin->idpetugas]);

        return [
            'lead' => $lead,
            'quotation' => $quotation,
            'po' => $po,
            'suratJalan' => $suratJalan,
            'workOrder' => $workOrder,
            'invoice' => $invoice,
            'customer' => $customer,
            'petugas' => $this->teknisi,
        ];
    }

    public function test_new_records_get_a_random_url_code_and_keep_their_primary_key(): void
    {
        $dokumen = $this->rantaiDokumen();

        foreach ($dokumen as $nama => $model) {
            $this->assertMatchesRegularExpression(self::POLA_KODE, (string) $model->kode_url, $nama);
            $this->assertSame($model->kode_url, $model->getRouteKey(), $nama);
            $this->assertNotSame($model->kode_url, (string) $model->getKey(), $nama);
        }

        $kode = array_map(fn (Model $model): string => $model->kode_url, $dokumen);

        $this->assertSame(count($kode), count(array_unique($kode)));
    }

    public function test_seeded_accounts_get_a_url_code_even_without_model_events(): void
    {
        $this->seed();

        $this->assertSame(0, Petugas::query()->whereNull('kode_url')->count());
    }

    /** @return array<string, array{string, string, string}> */
    public static function halamanRekaman(): array
    {
        return [
            'lead' => ['lead', 'admin.leads.show', 'admin'],
            'quotation' => ['quotation', 'admin.quotation.show', 'admin'],
            'quotation pdf' => ['quotation', 'admin.quotation.pdf', 'admin'],
            'po' => ['po', 'admin.po.show', 'admin'],
            'po pdf' => ['po', 'admin.po.pdf', 'admin'],
            'surat jalan' => ['suratJalan', 'admin.surat-jalan.show', 'admin'],
            'surat jalan pdf' => ['suratJalan', 'admin.surat-jalan.pdf', 'admin'],
            'work order' => ['workOrder', 'admin.work-order.show', 'admin'],
            'work order pdf' => ['workOrder', 'admin.work-order.pdf', 'admin'],
            'work order teknisi' => ['workOrder', 'teknisi.work-order.show', 'teknisi'],
            'work order teknisi pdf' => ['workOrder', 'teknisi.work-order.pdf', 'teknisi'],
            'invoice' => ['invoice', 'admin.invoice.show', 'admin'],
            'invoice pdf' => ['invoice', 'admin.invoice.pdf', 'admin'],
            'customer' => ['customer', 'admin.customer.edit', 'admin'],
            'petugas' => ['petugas', 'admin.petugas.edit', 'admin'],
        ];
    }

    #[DataProvider('halamanRekaman')]
    public function test_page_opens_with_the_code_and_old_urls_return_404(string $nama, string $rute, string $peran): void
    {
        $model = $this->rantaiDokumen()[$nama];
        $url = route($rute, $model);
        $pengguna = $peran === 'teknisi' ? $this->teknisi : $this->admin;

        $this->assertStringContainsString($model->kode_url, $url);
        $this->actingAs($pengguna)->get($url)->assertOk();

        $nomor = match ($nama) {
            'lead' => $model->kode,
            'quotation' => $model->nomor_quotation,
            default => null,
        };

        foreach (array_filter([(string) $model->getKey(), $nomor, strtoupper($model->kode_url)]) as $lama) {
            $this->actingAs($pengguna)->get(str_replace($model->kode_url, $lama, $url))->assertNotFound();
        }
    }

    public function test_actions_addressed_by_old_identifiers_change_nothing(): void
    {
        $dokumen = $this->rantaiDokumen();
        $customerLain = Customer::factory()->create();
        $this->actingAs($this->admin);

        $this->delete('/admin/customer/'.$customerLain->idcust)->assertNotFound();
        $this->delete('/admin/petugas/'.$this->teknisi->idpetugas)->assertNotFound();
        $this->patch('/admin/leads/'.$dokumen['lead']->id, ['status' => Lead::STATUS_DIHUBUNGI])->assertNotFound();
        $this->patch('/admin/po/'.$dokumen['po']->pono.'/status', ['status' => Po::STATUS_BATAL])->assertNotFound();
        $this->patch('/admin/invoice/'.$dokumen['invoice']->invno.'/batal', ['alasan' => 'uji'])->assertNotFound();

        $this->assertModelExists($customerLain);
        $this->assertModelExists($this->teknisi);
        $this->assertSame(Lead::STATUS_BARU, $dokumen['lead']->fresh()->status);
        $this->assertSame(Po::STATUS_DIPROSES, $dokumen['po']->fresh()->status);
    }

    public function test_technician_cannot_reach_another_technicians_work_order(): void
    {
        $workOrder = $this->rantaiDokumen()['workOrder'];
        $orangLain = Petugas::factory()->create(['role' => 'teknisi']);
        $this->actingAs($orangLain);

        $this->get(route('teknisi.work-order.show', $workOrder))->assertNotFound();
        $this->get(route('teknisi.work-order.pdf', $workOrder))->assertNotFound();
        $this->patch(route('teknisi.work-order.start', $workOrder), ['tanggal_mulai' => now()->toDateString()])->assertNotFound();
        $this->patch(route('teknisi.work-order.notes', $workOrder), ['catatan_teknisi' => 'uji'])->assertNotFound();
        $this->patch(route('teknisi.work-order.complete', $workOrder), ['tanggal_selesai' => now()->toDateString(), 'tanggal_bast' => now()->toDateString()])->assertNotFound();
        $this->get(route('admin.work-order.show', $workOrder))->assertForbidden();

        $this->assertSame(WorkOrder::STATUS_MENUNGGU, $workOrder->fresh()->status);
        $this->assertNull($workOrder->fresh()->catatan_teknisi);
    }

    public function test_links_that_carry_a_record_in_the_query_string_use_the_code(): void
    {
        $dokumen = $this->rantaiDokumen();
        $lead = Lead::factory()->create(['nama' => 'Pemohon Kode']);
        $quotation = Quotation::factory()->status(Quotation::STATUS_DISETUJUI)->create();
        $this->actingAs($this->admin);

        $this->get(route('admin.leads.show', $lead))
            ->assertSee(route('admin.quotation.create', ['lead' => $lead->kode_url]), false);
        $this->get(route('admin.quotation.create', ['lead' => $lead->kode_url]))->assertOk()->assertSee('Pemohon Kode');
        $this->get(route('admin.quotation.create', ['lead' => $lead->id]))->assertNotFound();
        $this->get(route('admin.quotation.create', ['lead_id' => $lead->id]))->assertNotFound();

        $this->get(route('admin.quotation.show', $quotation))
            ->assertSee(route('admin.po.create', ['quotation' => $quotation->kode_url]), false);
        $this->get(route('admin.po.create', ['quotation' => $quotation->kode_url]))->assertOk();
        $this->get(route('admin.po.create', ['quotation' => $quotation->id]))->assertNotFound();
        $this->get(route('admin.po.create', ['quotation_id' => $quotation->id]))->assertNotFound();

        $teknisiLain = Petugas::factory()->create(['role' => 'teknisi']);

        $this->get(route('admin.work-order.index', ['teknisi' => $this->teknisi->kode_url]))
            ->assertSee($dokumen['workOrder']->nomor_wo)
            ->assertSee('value="'.$this->teknisi->kode_url.'"', false)
            ->assertDontSee('value="'.$this->teknisi->idpetugas.'"', false);
        $this->get(route('admin.work-order.index', ['teknisi' => $teknisiLain->kode_url]))
            ->assertDontSee($dokumen['workOrder']->nomor_wo);
        $this->get(route('admin.work-order.index', ['teknisi' => 'tidak-dikenal']))
            ->assertDontSee($dokumen['workOrder']->nomor_wo);
    }

    public function test_every_internal_link_uses_codes_and_resolves(): void
    {
        $dokumen = $this->rantaiDokumen();
        Quotation::factory()->status(Quotation::STATUS_DISETUJUI)->create();
        $barang = BarangJasa::factory()->create();

        foreach (['po' => $dokumen['po']->pono, 'sj' => $dokumen['suratJalan']->nosuratjalan] as $tipe => $referensi) {
            StokMutasi::create([
                'idbarangjasa' => $barang->idbarangjasa, 'jenis' => 'keluar', 'qty' => 1, 'stok_sebelum' => 2,
                'stok_sesudah' => 1, 'referensi_tipe' => $tipe, 'referensi_id' => $referensi, 'idpetugas' => $this->admin->idpetugas,
            ]);
        }

        $this->telusuri($this->admin, [
            route('admin.dashboard'), route('admin.leads.index'), route('admin.quotation.index'), route('admin.po.index'),
            route('admin.surat-jalan.index'), route('admin.work-order.index'), route('admin.invoice.index'),
            route('admin.customer.index'), route('admin.petugas.index'), route('admin.stok.index'), route('admin.stok.show', $barang),
        ]);

        $this->telusuri($this->teknisi, [route('teknisi.work-order')]);
    }

    /**
     * Ikuti semua tautan internal dari halaman awal; periksa juga action formulirnya.
     *
     * @param  array<int, string>  $antrean
     */
    private function telusuri(Petugas $pengguna, array $antrean): void
    {
        $dilihat = [];
        $diperiksa = 0;

        while ($antrean !== []) {
            $url = array_shift($antrean);

            if (isset($dilihat[$url])) {
                continue;
            }

            $dilihat[$url] = true;
            $respons = $this->actingAs($pengguna)->get($url);
            $this->assertSame(200, $respons->getStatusCode(), "Tidak bisa dibuka: {$url}");

            if (! str_contains((string) $respons->headers->get('Content-Type'), 'text/html')) {
                continue;
            }

            preg_match_all('/\b(href|action)="([^"]+)"/', $respons->getContent(), $cocok, PREG_SET_ORDER);

            foreach ($cocok as [, $atribut, $nilai]) {
                $tautan = html_entity_decode($nilai);
                $jalur = (string) parse_url($tautan, PHP_URL_PATH);

                if (preg_match('#^/(?:admin|teknisi)/(?:'.self::MODUL.')/(.+)$#', $jalur, $bagian)) {
                    $segmen = explode('/', $bagian[1]);
                    $kode = $segmen[0] === 'create' ? ($segmen[1] ?? null) : $segmen[0];
                    $diperiksa++;

                    if ($kode !== null) {
                        $this->assertMatchesRegularExpression(self::POLA_KODE, $kode, "URL tanpa kode di {$url}: {$tautan}");
                    }
                }

                parse_str((string) parse_url($tautan, PHP_URL_QUERY), $query);

                foreach (['lead', 'quotation', 'teknisi'] as $kunci) {
                    if (isset($query[$kunci])) {
                        $this->assertMatchesRegularExpression(self::POLA_KODE, $query[$kunci], "Query tanpa kode: {$tautan}");
                    }
                }

                $this->assertArrayNotHasKey('lead_id', $query, $tautan);
                $this->assertArrayNotHasKey('quotation_id', $query, $tautan);

                if ($atribut === 'href' && preg_match('#^/(admin|teknisi)/#', $jalur)) {
                    $antrean[] = strtok($tautan, '#');
                }
            }
        }

        $this->assertGreaterThan(0, $diperiksa);
    }

    public function test_migration_fills_codes_for_existing_records_without_touching_them(): void
    {
        $dokumen = $this->rantaiDokumen();
        $migration = require database_path('migrations/2026_12_14_140314_add_kode_url_to_internal_tables.php');
        $sebelum = array_map(fn (Model $model): array => [$model->getKey(), (string) $model->fresh()->updated_at], $dokumen);

        $migration->down();
        $migration->up();

        $kode = [];

        foreach ($dokumen as $nama => $model) {
            $baru = $model->fresh();
            $kode[] = $baru->kode_url;

            $this->assertMatchesRegularExpression(self::POLA_KODE, (string) $baru->kode_url, $nama);
            $this->assertSame($sebelum[$nama], [$baru->getKey(), (string) $baru->updated_at], $nama);
        }

        $this->assertSame(count($kode), count(array_unique($kode)));
    }
}
