<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Kategori;
use App\Models\Lead;
use App\Models\LeadItem;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RfqIsianKhususTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        config()->set('perusahaan.whatsapp', '6281200000000');
    }

    private function produk(string $jenisRfq, string $nama, array $atribut = []): BarangJasa
    {
        $factory = BarangJasa::factory()->for(Kategori::factory()->create(['jenis_rfq' => $jenisRfq]), 'kategori');

        if (in_array($jenisRfq, ['instalasi', 'reparasi'], true)) {
            $factory = $factory->jasa();
        }

        return $factory->create(['nama_barang' => $nama, 'ukuran' => '-', 'unit' => '-', ...$atribut]);
    }

    private function keranjang(BarangJasa ...$produk): void
    {
        foreach ($produk as $satu) {
            $this->post(route('rfq.add', $satu));
        }
    }

    /** @param array<string, array<string, mixed>> $items */
    private function kirim(array $items = [], array $override = [])
    {
        return $this->from(route('rfq.index'))->post(route('rfq.store'), array_merge([
            'nama' => 'Budi Santoso',
            'perusahaan' => 'PT Maju Bersama',
            'telepon' => '081234567890',
            'items' => $items,
        ], $override));
    }

    private function item(BarangJasa $produk): LeadItem
    {
        return LeadItem::query()->where('idbarangjasa', $produk->idbarangjasa)->sole();
    }

    public function test_company_name_is_required(): void
    {
        $produk = $this->produk('umum', 'Regulator');
        $this->keranjang($produk);

        $this->kirim(override: ['perusahaan' => ''])->assertSessionHasErrors('perusahaan');

        $this->assertSame(0, Lead::count());
    }

    public function test_gas_without_unit_is_rejected_and_purity_is_optional(): void
    {
        $gas = $this->produk('gas', 'Oksigen', ['unit' => 'Tabung', 'ukuran' => '6m3']);
        $this->keranjang($gas);
        $id = $gas->idbarangjasa;

        $this->kirim()->assertSessionHasErrors(["items.{$id}.satuan_qty" => 'Pilih satuan jumlah: tabung atau m3.']);
        $this->kirim([$id => ['satuan_qty' => 'liter']])->assertSessionHasErrors("items.{$id}.satuan_qty");
        $this->kirim([$id => ['satuan_qty' => 'm3']], ['qty' => [$id => '']])->assertSessionHasErrors("qty.{$id}");
        $this->assertSame(0, Lead::count());

        $this->kirim([$id => ['satuan_qty' => 'm3', 'purity' => '']], ['qty' => [$id => 10]])->assertSessionHasNoErrors();

        $this->assertSame('m3', $this->item($gas)->satuan_qty);
        $this->assertNull($this->item($gas)->purity);
        $this->assertStringContainsString("1. Oksigen (6m3) - 10 m3\n", Lead::sole()->pesan_whatsapp);
    }

    public function test_installation_without_survey_address_is_rejected(): void
    {
        $instalasi = $this->produk('instalasi', 'Instalasi Pipa Gas');
        $this->keranjang($instalasi);
        $id = $instalasi->idbarangjasa;

        $this->kirim()->assertSessionHasErrors(["items.{$id}.alamat_survey" => 'Alamat survey wajib diisi.']);
        $this->assertSame(0, Lead::count());

        // Alamat survey sudah menjadi lokasi pekerjaan, jadi alamat umum tidak diminta lagi.
        $this->kirim([$id => ['alamat_survey' => "Jl. Industri 1,\nCikarang"]])->assertSessionHasNoErrors();

        $this->assertSame("Jl. Industri 1,\nCikarang", $this->item($instalasi)->alamat_survey);
        $this->assertStringContainsString('Alamat survey: Jl. Industri 1, Cikarang', Lead::sole()->pesan_whatsapp);
    }

    public function test_repair_requires_method_and_complaint(): void
    {
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($reparasi);
        $id = $reparasi->idbarangjasa;

        $this->kirim()->assertSessionHasErrors([
            "items.{$id}.metode_penyerahan" => 'Pilih metode penyerahan tangki.',
            "items.{$id}.keluhan" => 'Keluhan tangki wajib diisi.',
        ]);
        $this->kirim([$id => ['metode_penyerahan' => 'antar']])->assertSessionHasErrors("items.{$id}.keluhan");
        $this->kirim([$id => ['keluhan' => 'Bocor']])->assertSessionHasErrors("items.{$id}.metode_penyerahan");
        $this->assertSame(0, Lead::count());
    }

    public function test_repair_pickup_requires_pickup_address(): void
    {
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($reparasi);
        $id = $reparasi->idbarangjasa;

        $this->kirim([$id => ['metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor']])
            ->assertSessionHasErrors(["items.{$id}.alamat_penjemputan" => 'Alamat penjemputan wajib diisi untuk metode Jemput.']);
        $this->assertSame(0, Lead::count());

        $this->kirim([$id => ['metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor', 'alamat_penjemputan' => 'Gudang B']])
            ->assertSessionHasNoErrors();

        $this->assertSame('Gudang B', $this->item($reparasi)->alamat_penjemputan);
        $this->assertNull($this->item($reparasi)->foto_tangki);
        $this->assertStringNotContainsString('foto tangki', Lead::sole()->pesan_whatsapp);
    }

    public function test_repair_dropped_off_by_customer_ignores_pickup_address(): void
    {
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($reparasi);

        $this->kirim([$reparasi->idbarangjasa => ['metode_penyerahan' => 'antar', 'keluhan' => 'Penyok', 'alamat_penjemputan' => 'Sisa isian']])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->item($reparasi)->alamat_penjemputan);
        $this->assertStringNotContainsString('Sisa isian', Lead::sole()->pesan_whatsapp);
    }

    public function test_tank_photo_is_converted_and_stored_privately(): void
    {
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($reparasi);

        $this->kirim([$reparasi->idbarangjasa => [
            'metode_penyerahan' => 'antar',
            'keluhan' => 'Cat mengelupas',
            'foto_tangki' => UploadedFile::fake()->image('tangki saya.jpg', 1600, 900),
        ]])->assertSessionHasNoErrors();

        $path = $this->item($reparasi)->foto_tangki;
        $this->assertMatchesRegularExpression('#\Atangki/[A-Za-z0-9]{40}\.webp\z#', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('local')->get($path))['mime']);
        $this->assertStringContainsString('foto tangki tersimpan di sistem', Lead::sole()->pesan_whatsapp);
        $this->assertStringNotContainsString($path, Lead::sole()->pesan_whatsapp);
        $this->assertStringNotContainsString('tangki/', Lead::sole()->pesan_whatsapp);
    }

    /** @return array<string, array{string, int, string}> */
    public static function fotoDitolak(): array
    {
        return [
            'bukan gambar' => ['catatan.pdf', 10, 'Foto tangki harus berupa gambar JPG, PNG, atau WebP.'],
            'gif' => ['tangki.gif', 10, 'Foto tangki harus berupa gambar JPG, PNG, atau WebP.'],
            'terlalu besar' => ['tangki.jpg', 2049, 'Ukuran foto tangki paling besar 2 MB.'],
        ];
    }

    #[DataProvider('fotoDitolak')]
    public function test_invalid_tank_photo_is_rejected(string $nama, int $kilobyte, string $pesan): void
    {
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($reparasi);
        $id = $reparasi->idbarangjasa;

        $this->kirim([$id => [
            'metode_penyerahan' => 'antar',
            'keluhan' => 'Bocor',
            'foto_tangki' => UploadedFile::fake()->create($nama, $kilobyte),
        ]])->assertSessionHasErrors(["items.{$id}.foto_tangki" => $pesan]);

        $this->assertSame(0, Lead::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_text_sent_as_tank_photo_is_not_stored_as_a_path(): void
    {
        $umum = $this->produk('umum', 'Regulator');
        $this->keranjang($umum);

        $this->kirim([$umum->idbarangjasa => ['foto_tangki' => '../.env', 'keluhan' => 'titipan']])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->item($umum)->foto_tangki);
        $this->assertNull($this->item($umum)->keluhan);
    }

    public function test_mixed_cart_is_saved_completely_and_message_lists_every_item(): void
    {
        $gas = $this->produk('gas', 'Argon', ['unit' => 'Tabung', 'ukuran' => '6m3']);
        $sparepart = $this->produk('umum', 'Regulator', ['unit' => 'Pcs', 'ukuran' => '-']);
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($gas, $sparepart, $reparasi);

        $this->kirim([
            $gas->idbarangjasa => ['satuan_qty' => 'tabung', 'purity' => '99,99%'],
            $reparasi->idbarangjasa => ['metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor di katup', 'alamat_penjemputan' => 'Jl. Gudang 2'],
        ], ['qty' => [$gas->idbarangjasa => 4, $sparepart->idbarangjasa => 2]])->assertSessionHasNoErrors();

        $lead = Lead::with('items')->sole();
        $this->assertSame('campuran', $lead->jenis);
        $this->assertCount(3, $lead->items);
        $this->assertSame(['tabung', '99,99%'], [$this->item($gas)->satuan_qty, $this->item($gas)->purity]);
        $this->assertSame(
            ['jemput', 'Bocor di katup', 'Jl. Gudang 2'],
            [$this->item($reparasi)->metode_penyerahan, $this->item($reparasi)->keluhan, $this->item($reparasi)->alamat_penjemputan],
        );
        $this->assertStringContainsString(
            "1. Argon (6m3) - 4 tabung, Purity: 99,99%\n"
            ."2. Regulator (Pcs) - 2 Pcs\n"
            .'3. Reparasi Tangki - 1 paket/layanan, Metode penyerahan: Jemput Tangki ke Lokasi, Keluhan: Bocor di katup, Alamat penjemputan: Jl. Gudang 2',
            $lead->pesan_whatsapp,
        );
    }

    public function test_cart_page_shows_the_fields_that_match_each_item(): void
    {
        $gas = $this->produk('gas', 'Argon');
        $instalasi = $this->produk('instalasi', 'Instalasi Pipa');
        $this->keranjang($gas, $instalasi);

        $this->get(route('rfq.index'))->assertOk()
            ->assertSee('name="items['.$gas->idbarangjasa.'][satuan_qty]"', false)
            ->assertSee('name="items['.$gas->idbarangjasa.'][purity]"', false)
            ->assertSee('name="items['.$instalasi->idbarangjasa.'][alamat_survey]"', false)
            ->assertDontSee('[keluhan]', false)
            ->assertDontSee('items['.$instalasi->idbarangjasa.'][satuan_qty]', false)
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_update_button_keeps_item_fields_and_accepts_an_attached_photo(): void
    {
        $reparasi = $this->produk('reparasi', 'Reparasi Tangki');
        $this->keranjang($reparasi);
        $id = $reparasi->idbarangjasa;

        $this->patch(route('rfq.update', $reparasi), [
            'qty' => [$id => 2],
            'items' => [$id => ['keluhan' => 'Penyok di sisi', 'foto_tangki' => UploadedFile::fake()->image('a.jpg')]],
        ])->assertRedirect(route('rfq.index'));

        $this->get(route('rfq.index'))->assertSee('Penyok di sisi');
    }

    public function test_tank_photo_is_only_reachable_by_admin_sales(): void
    {
        Storage::disk('local')->put('tangki/'.str_repeat('a', 40).'.webp', 'isi-foto');
        $lead = Lead::factory()->create();
        $lead->items()->create(['nama_barang' => 'Reparasi Tangki', 'qty' => 1, 'foto_tangki' => 'tangki/'.str_repeat('a', 40).'.webp']);
        $url = route('admin.leads.foto-tangki', [$lead, str_repeat('a', 40).'.webp']);

        $this->get($url)->assertRedirect(route('login'));

        foreach (['teknisi', 'pimpinan'] as $role) {
            $this->actingAs(Petugas::factory()->create(['role' => $role]))->get($url)->assertForbidden();
        }

        $admin = Petugas::factory()->create(['role' => 'admin_sales']);
        $respons = $this->actingAs($admin)->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame('isi-foto', $respons->streamedContent());
        $this->assertStringContainsString('private', $respons->headers->get('Cache-Control'));

        // Foto hanya bisa dibuka lewat lead pemiliknya.
        $this->get(route('admin.leads.foto-tangki', [Lead::factory()->create(), str_repeat('a', 40).'.webp']))->assertNotFound();
    }

    public function test_lead_detail_and_new_quotation_show_item_fields(): void
    {
        $lead = Lead::factory()->create();
        $lead->items()->create(['nama_barang' => 'Argon', 'qty' => 5, 'unit' => 'Tabung', 'satuan_qty' => 'm3', 'purity' => '99,99%']);
        $lead->items()->create([
            'nama_barang' => 'Reparasi Tangki', 'tipe' => 'jasa', 'qty' => 1,
            'metode_penyerahan' => 'jemput', 'keluhan' => 'Katup bocor', 'alamat_penjemputan' => 'Jl. Gudang 2',
            'foto_tangki' => 'tangki/'.str_repeat('b', 40).'.webp',
        ]);
        $admin = Petugas::factory()->create(['role' => 'admin_sales']);
        $foto = route('admin.leads.foto-tangki', [$lead, str_repeat('b', 40).'.webp']);

        $this->actingAs($admin)->get(route('admin.leads.show', $lead))->assertOk()
            ->assertSee('99,99%')->assertSee('Jemput Tangki ke Lokasi')->assertSee('Katup bocor')->assertSee('Jl. Gudang 2')
            ->assertSee('src="'.$foto.'"', false);

        $this->actingAs($admin)->get(route('admin.quotation.create', ['lead' => $lead->kode_url]))->assertOk()
            ->assertSee('Isian khusus dari pemohon')
            ->assertSee('Katup bocor')
            ->assertSee("Argon - 5 m3, Purity: 99,99%\n", false)
            ->assertSee('value="m3"', false);
    }

    public function test_admin_sets_the_rfq_type_of_a_category(): void
    {
        $admin = Petugas::factory()->create(['role' => 'admin_sales']);
        $kategori = Kategori::factory()->create(['nama' => 'Gas Khusus']);
        $this->assertSame('umum', $kategori->refresh()->jenis_rfq);

        $this->actingAs($admin)->get(route('admin.kategori.edit', $kategori))->assertOk()->assertSee('name="jenis_rfq"', false);

        $this->put(route('admin.kategori.update', $kategori), ['nama' => 'Gas Khusus', 'jenis_rfq' => 'gas'])
            ->assertSessionHasNoErrors();
        $this->assertSame('gas', $kategori->refresh()->jenis_rfq);

        $this->put(route('admin.kategori.update', $kategori), ['nama' => 'Gas Khusus', 'jenis_rfq' => 'lain'])
            ->assertSessionHasErrors('jenis_rfq');

        $this->post(route('admin.kategori.store'), ['nama' => 'Jasa Las', 'jenis_rfq' => 'instalasi'])->assertSessionHasNoErrors();
        $this->assertSame('instalasi', Kategori::query()->where('slug', 'jasa-las')->value('jenis_rfq'));
    }

    public function test_migration_fills_the_rfq_type_of_existing_categories_by_slug(): void
    {
        $migration = require glob(database_path('migrations/*_add_jenis_rfq_to_kategori_table.php'))[0];
        $migration->down();

        foreach (['gas-industri', 'gas-media', 'jasa-instalasi', 'jasa-reparasi-dan-perawatan', 'lainnya'] as $slug) {
            Kategori::query()->create(['nama' => $slug, 'slug' => $slug, 'urutan' => 1]);
        }

        $migration->up();

        $this->assertSame(
            ['gas-industri' => 'gas', 'gas-media' => 'gas', 'jasa-instalasi' => 'instalasi', 'jasa-reparasi-dan-perawatan' => 'reparasi', 'lainnya' => 'umum'],
            Kategori::query()->pluck('jenis_rfq', 'slug')->all(),
        );
    }
}
