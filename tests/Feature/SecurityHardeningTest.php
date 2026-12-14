<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Petugas;
use App\Providers\AppServiceProvider;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('halamanWeb')]
    public function test_every_response_carries_the_security_headers(string $path, int $status): void
    {
        $this->get($path)
            ->assertStatus($status)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    /** @return array<string, array{string, int}> */
    public static function halamanWeb(): array
    {
        return ['beranda' => ['/', 200], 'login' => ['/login', 200], 'halaman tidak ada' => ['/tidak-ada', 404]];
    }

    public function test_hsts_is_sent_only_in_production_over_https(): void
    {
        $this->get('https://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';

        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_generated_links_use_https_in_production(): void
    {
        $this->assertStringStartsWith('http://', url('/login'));

        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', url('/login'));
    }

    public function test_login_route_is_limited_per_ip_even_when_the_email_changes(): void
    {
        foreach (range(1, 20) as $percobaan) {
            $this->post(route('login.attempt'), ['email' => "tebak{$percobaan}@contoh.id", 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.attempt'), ['email' => 'tebak21@contoh.id', 'password' => 'salah'])
            ->assertTooManyRequests();
    }

    public function test_contact_message_is_saved_as_a_lead_the_admin_can_open(): void
    {
        $this->post(route('contact.submit'), ['name' => 'Rina', 'phone' => '081234567890', 'message' => 'Butuh pasokan oksigen.'])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        $lead = Lead::query()->sole();
        $this->assertSame(['Rina', '081234567890', 'Butuh pasokan oksigen.', 'kontak', 'baru'], [$lead->nama, $lead->telepon, $lead->catatan, $lead->jenis, $lead->status]);
        $this->assertStringStartsWith('RFQ-', $lead->kode);

        $admin = Petugas::factory()->create();
        $this->actingAs($admin)->get(route('admin.leads.index', ['jenis' => 'kontak']))
            ->assertOk()
            ->assertSee('Rina')
            ->assertSee('Pesan kontak')
            ->assertDontSee('Pesan kontak, 0 item');
        $this->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->assertSee('Pesan dari form Kontak')
            ->assertSee('Butuh pasokan oksigen.')
            ->assertDontSee('Item yang diminta')
            ->assertDontSee('Pesan WhatsApp yang dikirim pelanggan');
        $this->get(route('admin.quotation.create', ['lead' => $lead->kode_url]))->assertOk();
    }

    public function test_contact_form_rejects_bots_that_fill_the_honeypot(): void
    {
        $this->get(route('contact'))->assertSee('name="website"', false);

        $this->post(route('contact.submit'), ['name' => 'Bot', 'phone' => '081234567890', 'message' => 'Iklan', 'website' => 'http://spam.example'])
            ->assertSessionHasErrors('website');

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_contact_form_allows_five_messages_per_minute(): void
    {
        $isian = ['name' => 'Rina', 'phone' => '081234567890', 'message' => 'Halo'];

        foreach (range(1, 5) as $percobaan) {
            $this->post(route('contact.submit'), $isian)->assertSessionHasNoErrors();
        }

        $this->post(route('contact.submit'), $isian)->assertTooManyRequests();
        $this->assertDatabaseCount('leads', 5);

        // Hitungannya terpisah: pengunjung yang kena batas di Kontak tetap bisa mencoba login.
        $this->post(route('login.attempt'), ['email' => 'siapa@contoh.id', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
    }

    public function test_seeder_creates_accounts_with_the_passwords_from_the_environment(): void
    {
        config(['seeder.password' => ['admin_sales' => 'AdminUji2026', 'teknisi' => 'TeknisiUji2026', 'pimpinan' => 'PimpinanUji2026']]);

        $this->seed(PetugasSeeder::class);

        foreach (config('seeder.password') as $role => $password) {
            $this->assertTrue(Hash::check($password, Petugas::query()->where('role', $role)->sole()->password));
        }
    }

    public function test_seeder_stops_without_creating_accounts_when_a_password_is_missing(): void
    {
        config(['seeder.password' => ['admin_sales' => 'AdminUji2026', 'teknisi' => '', 'pimpinan' => null]]);

        try {
            $this->seed(PetugasSeeder::class);
            $this->fail('Seeder harus berhenti bila password belum diisi.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('SEED_TEKNISI_PASSWORD, SEED_PIMPINAN_PASSWORD', $exception->getMessage());
            $this->assertStringNotContainsString('SEED_ADMIN_PASSWORD', $exception->getMessage());
        }

        $this->assertDatabaseCount('petugas', 0);
    }
}
