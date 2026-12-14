<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\LeadItem;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLeadTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_lead_log(): void
    {
        $lead = Lead::factory()->create();

        $this->get(route('admin.leads.index'))->assertRedirect(route('login'));
        $this->get(route('admin.leads.show', $lead))->assertRedirect(route('login'));
        $this->patch(route('admin.leads.update', $lead), ['status' => 'dihubungi'])->assertRedirect(route('login'));
    }

    public function test_non_admin_staff_cannot_open_lead_log(): void
    {
        $lead = Lead::factory()->create();
        $teknisi = Petugas::factory()->create(['role' => 'teknisi']);

        $this->actingAs($teknisi)->get(route('admin.leads.index'))->assertForbidden();
        $this->actingAs($teknisi)->get(route('admin.leads.show', $lead))->assertForbidden();
        $this->actingAs($teknisi)->patch(route('admin.leads.update', $lead), ['status' => 'batal'])->assertForbidden();
    }

    public function test_admin_sees_leads_and_can_filter_by_status_and_keyword(): void
    {
        $admin = Petugas::factory()->create();
        Lead::factory()->create(['nama' => 'Pelanggan Baru Satu']);
        Lead::factory()->status('dihubungi')->create(['nama' => 'Pelanggan Sudah Dihubungi']);

        $this->actingAs($admin)->get(route('admin.leads.index'))
            ->assertOk()
            ->assertSee('Pelanggan Baru Satu')
            ->assertSee('Pelanggan Sudah Dihubungi');

        $this->actingAs($admin)->get(route('admin.leads.index', ['status' => 'baru']))
            ->assertSee('Pelanggan Baru Satu')
            ->assertDontSee('Pelanggan Sudah Dihubungi');

        $this->actingAs($admin)->get(route('admin.leads.index', ['q' => 'Sudah Dihubungi']))
            ->assertSee('Pelanggan Sudah Dihubungi')
            ->assertDontSee('Pelanggan Baru Satu');
    }

    public function test_lead_list_shows_status_counts_and_who_is_asking(): void
    {
        $admin = Petugas::factory()->create();
        Lead::factory()->create(['perusahaan' => 'PT Sumber Gas', 'telepon' => '081200000001']);
        Lead::factory()->status('batal')->create();

        $this->actingAs($admin)->get(route('admin.leads.index'))
            ->assertOk()
            ->assertSeeInOrder(['Ringkasan status lead', 'Semua', 'Baru', 'Sudah dihubungi', 'Jadi quotation', 'Batal'])
            ->assertSee('PT Sumber Gas · 081200000001')
            ->assertSee('Produk, 0 item')
            ->assertSee('2 lead');
    }

    public function test_lead_list_can_be_filtered_by_type_and_date_then_cleared(): void
    {
        $admin = Petugas::factory()->create();
        Lead::factory()->create(['nama' => 'Peminta Jasa', 'jenis' => 'jasa']);
        Lead::factory()->create(['nama' => 'Peminta Produk']);

        $this->actingAs($admin)->get(route('admin.leads.index', ['jenis' => 'jasa', 'dari' => now()->toDateString()]))
            ->assertSee('Peminta Jasa')
            ->assertDontSee('Peminta Produk')
            ->assertSee('Hapus pencarian');

        $this->actingAs($admin)->get(route('admin.leads.index', ['sampai' => now()->subDay()->toDateString()]))
            ->assertSee('Tidak ada lead yang cocok.');
    }

    public function test_admin_can_view_lead_detail_with_items(): void
    {
        $admin = Petugas::factory()->create();
        $lead = Lead::factory()->create(['nama' => 'Siti Aminah']);
        LeadItem::create([
            'lead_id' => $lead->id,
            'idbarangjasa' => 'BRG-0001',
            'nama_barang' => 'Tabung Argon',
            'tipe' => 'fisik',
            'unit' => 'tabung',
            'label_harga' => 'Harga sesuai permintaan',
            'qty' => 4,
        ]);

        $this->actingAs($admin)->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Tabung Argon')
            ->assertSee($lead->kode);
    }

    public function test_admin_can_update_status_and_internal_note(): void
    {
        $admin = Petugas::factory()->create();
        $lead = Lead::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.leads.update', $lead), [
                'status' => 'dihubungi',
                'catatan_internal' => 'Sudah ditelepon, minta survei Kamis.',
            ])
            ->assertRedirect(route('admin.leads.show', $lead));

        $lead->refresh();

        $this->assertSame('dihubungi', $lead->status);
        $this->assertSame('Sudah ditelepon, minta survei Kamis.', $lead->catatan_internal);
        $this->assertSame($admin->idpetugas, $lead->ditangani_oleh);
    }

    public function test_invalid_status_is_rejected(): void
    {
        $admin = Petugas::factory()->create();
        $lead = Lead::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.leads.update', $lead), ['status' => 'selesai-banget'])
            ->assertSessionHasErrors('status');

        $this->assertSame('baru', $lead->refresh()->status);
    }

    public function test_dashboard_shows_new_lead_count(): void
    {
        $admin = Petugas::factory()->create();
        Lead::factory()->count(3)->sequence(
            ['kode' => 'RFQ-20261116-0001'],
            ['kode' => 'RFQ-20261116-0002'],
            ['kode' => 'RFQ-20261116-0003'],
        )->create();
        Lead::factory()->status('batal')->create(['kode' => 'RFQ-20261116-0004']);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('3 <span', false)
            ->assertSee('baru dari 4 lead');
    }

    public function test_contact_message_to_the_customer_lists_the_requested_items(): void
    {
        $lead = Lead::factory()->create(['nama' => 'Budi', 'kode' => 'RFQ-20261116-0001']);
        $this->addItem($lead, ['nama_barang' => 'Tabung Oksigen', 'ukuran' => '6m3', 'unit' => null, 'qty' => 2]);
        $this->addItem($lead, ['nama_barang' => 'Gas Argon', 'unit' => 'tabung', 'qty' => 3]);
        $this->addItem($lead, ['nama_barang' => 'Instalasi Pipa', 'tipe' => 'jasa', 'unit' => '-', 'qty' => 1]);

        $this->assertSame(implode("\n", [
            'Halo Budi, kami dari '.config('perusahaan.nama').' menindaklanjuti permintaan penawaran RFQ-20261116-0001.',
            '',
            'Daftar permintaan:',
            '1. Tabung Oksigen (6m3) - 2 unit',
            '2. Gas Argon (tabung) - 3 tabung',
            '3. Instalasi Pipa - 1 paket/layanan',
        ]), $this->whatsappMessage($lead));
    }

    public function test_contact_message_lists_five_items_and_counts_the_rest(): void
    {
        $lead = Lead::factory()->create();

        foreach (range(1, 7) as $nomor) {
            $this->addItem($lead, ['nama_barang' => "Barang {$nomor}"]);
        }

        $pesan = $this->whatsappMessage($lead);

        $this->assertStringContainsString('5. Barang 5 - 1 unit', $pesan);
        $this->assertStringNotContainsString('Barang 6', $pesan);
        $this->assertStringEndsWith("\ndan 2 item lainnya", $pesan);
    }

    public function test_contact_message_with_exactly_five_items_has_no_remainder_line(): void
    {
        $lead = Lead::factory()->create();

        foreach (range(1, 5) as $nomor) {
            $this->addItem($lead, ['nama_barang' => "Barang {$nomor}"]);
        }

        $this->assertStringEndsWith("\n5. Barang 5 - 1 unit", $this->whatsappMessage($lead));
    }

    public function test_contact_message_for_a_contact_form_lead_is_only_the_opening_sentence(): void
    {
        $lead = Lead::factory()->create(['nama' => 'Sari', 'kode' => 'RFQ-20261116-0002', 'jenis' => Lead::JENIS_KONTAK]);

        $this->assertSame(
            'Halo Sari, kami dari '.config('perusahaan.nama').' menindaklanjuti permintaan penawaran RFQ-20261116-0002.',
            $this->whatsappMessage($lead),
        );
    }

    /** @param array<string, mixed> $atribut */
    private function addItem(Lead $lead, array $atribut): void
    {
        $lead->items()->create(['tipe' => 'fisik', 'qty' => 1, ...$atribut]);
    }

    /** Isi pesan pada tombol "Hubungi via WhatsApp" di halaman detail lead. */
    private function whatsappMessage(Lead $lead): string
    {
        $html = $this->actingAs(Petugas::factory()->create())
            ->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, preg_match('/href="(https:\/\/wa\.me\/[^"]+)"[^>]*>Hubungi via WhatsApp/', $html, $cocok));
        parse_str((string) parse_url(html_entity_decode($cocok[1]), PHP_URL_QUERY), $query);

        return $query['text'];
    }
}
