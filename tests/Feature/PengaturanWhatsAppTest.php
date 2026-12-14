<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Kategori;
use App\Models\Lead;
use App\Models\Pengaturan;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PengaturanWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['perusahaan.whatsapp' => '081111111111']);
    }

    private function admin(): Petugas
    {
        return Petugas::factory()->create(['role' => 'admin_sales']);
    }

    private function simpan(string $whatsapp = '081234567890', string $template = "Halo\n{daftar_item}")
    {
        return $this->actingAs($this->admin())
            ->from(route('admin.pengaturan-whatsapp.edit'))
            ->put(route('admin.pengaturan-whatsapp.update'), ['whatsapp' => $whatsapp, 'template_rfq' => $template]);
    }

    public function test_page_shows_config_values_until_the_admin_saves_their_own(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.pengaturan-whatsapp.edit'))
            ->assertOk()
            ->assertSee('value="081111111111"', false)
            ->assertSee('Halo Admin MJG, saya {nama} dari {perusahaan}.')
            ->assertSee('Halo Admin MJG, saya Nama Pemohon dari PT Contoh.')
            ->assertSee('1. Oksigen (6m3) - 4 tabung, Purity: 99,5%')
            ->assertSee('Pengaturan WhatsApp');
    }

    public function test_admin_can_change_the_number_and_template(): void
    {
        $this->simpan('+62 812-3456-7890', "Order {kode}:\r\n{daftar_item}")
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.pengaturan-whatsapp.edit'));

        $this->assertSame('+6281234567890', Pengaturan::nilai(Pengaturan::WHATSAPP));
        $this->assertSame("Order {kode}:\n{daftar_item}", Pengaturan::nilai(Pengaturan::TEMPLATE_RFQ));

        // Menyimpan lagi memperbarui baris yang sama dan cache tidak basi.
        $this->simpan('6281999999999')->assertSessionHasNoErrors();

        $this->assertSame('6281999999999', Pengaturan::nilai(Pengaturan::WHATSAPP));
        $this->assertDatabaseCount('pengaturan', 2);
    }

    #[DataProvider('peranLain')]
    public function test_other_roles_cannot_open_or_change_the_settings(string $peran): void
    {
        $petugas = Petugas::factory()->create(['role' => $peran]);

        $this->actingAs($petugas)->get(route('admin.pengaturan-whatsapp.edit'))->assertForbidden();
        $this->actingAs($petugas)
            ->put(route('admin.pengaturan-whatsapp.update'), ['whatsapp' => '081234567890', 'template_rfq' => '{daftar_item}'])
            ->assertForbidden();

        $this->assertDatabaseCount('pengaturan', 0);
    }

    /** @return array<string, array{string}> */
    public static function peranLain(): array
    {
        return ['teknisi' => ['teknisi'], 'pimpinan' => ['pimpinan']];
    }

    public function test_template_without_item_list_is_rejected(): void
    {
        $this->simpan(template: 'Halo, saya {nama}.')
            ->assertRedirect(route('admin.pengaturan-whatsapp.edit'))
            ->assertSessionHasErrors('template_rfq');

        $this->assertDatabaseCount('pengaturan', 0);
    }

    #[DataProvider('nomorTidakValid')]
    public function test_invalid_number_is_rejected(string $nomor): void
    {
        $this->simpan($nomor)->assertSessionHasErrors('whatsapp');

        $this->assertDatabaseCount('pengaturan', 0);
    }

    /** @return array<string, array{string}> */
    public static function nomorTidakValid(): array
    {
        return [
            'kosong' => [''],
            'huruf' => ['08123abc7890'],
            'awalan lain' => ['8123456789'],
            'terlalu pendek' => ['0812345'],
            'nol sesudah +62' => ['+62081234567890'],
        ];
    }

    public function test_rfq_message_and_redirect_use_the_saved_settings(): void
    {
        Pengaturan::simpan([
            Pengaturan::WHATSAPP => '081234567890',
            Pengaturan::TEMPLATE_RFQ => "{kode}|{nama}|{perusahaan}|{no_hp}\n{daftar_item}\nSelesai",
        ]);
        $produk = BarangJasa::factory()->create(['nama_barang' => 'Selang Gas', 'ukuran' => '-', 'unit' => 'meter']);
        $this->post(route('rfq.add', $produk), ['qty' => 2]);

        // Variabel yang diketik pemohon tidak boleh ikut diganti.
        $response = $this->post(route('rfq.store'), ['nama' => 'Budi {kode}', 'perusahaan' => 'PT Maju', 'telepon' => '081200000000']);

        $lead = Lead::sole();
        $this->assertSame("{$lead->kode}|Budi {kode}|PT Maju|081200000000\n1. Selang Gas (meter) - 2 meter\nSelesai", $lead->pesan_whatsapp);
        $response->assertRedirect('https://wa.me/6281234567890?text='.rawurlencode($lead->pesan_whatsapp));
    }

    public function test_default_template_keeps_every_item_detail_and_hides_empty_lines(): void
    {
        $lead = $this->kirimKeranjangLengkap();

        $this->assertSame(implode("\n", [
            'Halo Admin MJG, saya Budi dari PT Maju. Saya ingin mengajukan penawaran untuk:',
            '1. Argon (6m3) - 1 tabung, Purity: 99,99%',
            '2. Instalasi Pipa - 1 paket/layanan, Alamat survey: Jl. Industri 1',
            '3. Reparasi Tangki - 1 paket/layanan, Metode penyerahan: Jemput Tangki ke Lokasi, Keluhan: Bocor di katup, Alamat penjemputan: Jl. Gudang 2',
            "Mohon dihubungi di 081200000000. (No. permintaan: {$lead->kode})",
        ]), $lead->pesan_whatsapp);
    }

    public function test_default_template_shows_address_note_and_email_when_filled(): void
    {
        $lead = $this->kirimKeranjangLengkap(['alamat' => 'Kawasan Jababeka', 'catatan' => "Butuh cepat.\nHubungi pagi.", 'email' => 'budi@contoh.test']);

        $this->assertStringContainsString(
            "\nAlamat/lokasi: Kawasan Jababeka\nCatatan: Butuh cepat.\nHubungi pagi.\nEmail: budi@contoh.test\nMohon dihubungi",
            $lead->pesan_whatsapp,
        );
    }

    public function test_line_is_kept_when_at_least_one_of_its_variables_is_filled(): void
    {
        $lead = Lead::factory()->make(['telepon' => '081200000000', 'email' => null, 'catatan' => null]);

        $this->assertSame(
            "Kontak: 081200000000 / \n\nTerima kasih.",
            $lead->susunPesanRfq("Kontak: {no_hp} / {email}\n\nCatatan: {catatan}\nTerima kasih."),
        );
    }

    /** Gas, instalasi, dan reparasi dengan semua isian khususnya. */
    private function kirimKeranjangLengkap(array $pemohon = []): Lead
    {
        $produk = [];

        foreach (['gas' => 'Argon', 'instalasi' => 'Instalasi Pipa', 'reparasi' => 'Reparasi Tangki'] as $jenis => $nama) {
            $factory = BarangJasa::factory()->for(Kategori::factory()->create(['jenis_rfq' => $jenis]), 'kategori');
            $produk[$jenis] = ($jenis === 'gas' ? $factory : $factory->jasa())
                ->create(['nama_barang' => $nama, 'ukuran' => $jenis === 'gas' ? '6m3' : '-', 'unit' => '-']);
            $this->post(route('rfq.add', $produk[$jenis]));
        }

        $this->post(route('rfq.store'), [
            'nama' => 'Budi',
            'perusahaan' => 'PT Maju',
            'telepon' => '081200000000',
            'items' => [
                $produk['gas']->idbarangjasa => ['satuan_qty' => 'tabung', 'purity' => '99,99%'],
                $produk['instalasi']->idbarangjasa => ['alamat_survey' => 'Jl. Industri 1'],
                $produk['reparasi']->idbarangjasa => ['metode_penyerahan' => 'jemput', 'keluhan' => 'Bocor di katup', 'alamat_penjemputan' => 'Jl. Gudang 2'],
            ],
            ...$pemohon,
        ])->assertSessionHasNoErrors();

        return Lead::sole();
    }

    public function test_public_links_use_the_saved_number(): void
    {
        Pengaturan::simpan([Pengaturan::WHATSAPP => '081234567890']);
        $produk = BarangJasa::factory()->create();

        $this->get(route('contact'))
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('081234567890')
            ->assertDontSee('6281111111111', false);
        $this->get(route('login'))->assertSee('https://wa.me/6281234567890', false);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $produk->tautan_penawaran);
    }
}
