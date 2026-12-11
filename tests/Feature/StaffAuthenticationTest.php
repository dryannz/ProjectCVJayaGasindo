<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_is_available(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke ruang kerja')
            ->assertSee('Email petugas');
    }

    public function test_forgot_password_opens_a_whatsapp_chat_with_the_admin(): void
    {
        config(['perusahaan.whatsapp' => '0812-3456-7890']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890?text=Halo%20Admin%2C%20saya%20lupa%20password', false)
            ->assertSee('Hubungi admin lewat WhatsApp');
    }

    public function test_forgot_password_message_includes_the_email_only_after_a_failed_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email%20akun%20saya%3A%20"', false);

        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login.attempt'), ['email' => 'budi@perusahaan.co.id', 'password' => 'salah'])
            ->assertOk()
            ->assertSee('Email%20akun%20saya%3A%20budi%40perusahaan.co.id"', false);
    }

    public function test_forgot_password_falls_back_to_email_without_a_whatsapp_number(): void
    {
        config(['perusahaan.whatsapp' => '[ISI: Nomor WhatsApp]', 'perusahaan.email' => 'admin@perusahaan.co.id']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('mailto:admin@perusahaan.co.id', false)
            ->assertDontSee('wa.me', false);
    }

    #[DataProvider('roleRedirects')]
    public function test_staff_members_are_redirected_to_their_role_area(string $role, string $routeName): void
    {
        $petugas = Petugas::factory()->create([
            'role' => $role,
        ]);

        $this->post(route('login.attempt'), [
            'email' => $petugas->email,
            'password' => 'password',
        ])
            ->assertRedirect(route($routeName));

        $this->assertAuthenticatedAs($petugas);
    }

    public static function roleRedirects(): array
    {
        return [
            'admin sales' => ['admin_sales', 'admin.dashboard'],
            'teknisi' => ['teknisi', 'teknisi.work-order'],
            'pimpinan' => ['pimpinan', 'pimpinan.dashboard'],
        ];
    }

    public function test_authenticated_staff_opening_login_is_redirected_to_their_role_area(): void
    {
        $petugas = Petugas::factory()->create([
            'role' => 'teknisi',
        ]);

        $this->actingAs($petugas)
            ->get(route('login'))
            ->assertRedirect(route('teknisi.work-order'));
    }

    public function test_invalid_password_returns_an_indonesian_error(): void
    {
        $petugas = Petugas::factory()->create([
            'email' => 'wrong-password@example.test',
        ]);

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => $petugas->email,
                'password' => 'not-the-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
        $this->assertSame('Email atau password salah.', session('errors')->first('email'));
    }

    public function test_failed_login_shows_the_message_on_the_form_and_keeps_the_email(): void
    {
        $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => 'tidak-ada@example.test',
                'password' => 'salah',
            ])
            ->assertOk()
            ->assertSee('Email atau password salah.')
            ->assertSee('value="tidak-ada@example.test"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_guest_is_redirected_to_login_from_admin_area(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_member_with_the_wrong_role_is_forbidden(): void
    {
        $petugas = Petugas::factory()->create([
            'role' => 'teknisi',
        ]);

        $this->actingAs($petugas)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_teknisi_cannot_open_admin_sales_modules(): void
    {
        $petugas = Petugas::factory()->teknisi()->create();
        $adminRoutes = [
            'admin.dashboard',
            'admin.leads.index',
            'admin.customer.index',
            'admin.quotation.index',
            'admin.po.index',
            'admin.work-order.index',
            'admin.stok.index',
            'admin.kategori.index',
            'admin.produk.index',
        ];

        foreach ($adminRoutes as $routeName) {
            $this->actingAs($petugas)
                ->get(route($routeName))
                ->assertForbidden();
        }
    }

    public function test_pimpinan_can_open_own_dashboard_but_not_work_order(): void
    {
        $petugas = Petugas::factory()->create([
            'role' => 'pimpinan',
        ]);

        $this->actingAs($petugas)
            ->get(route('pimpinan.dashboard'))
            ->assertOk();

        $this->actingAs($petugas)
            ->get(route('admin.work-order.index'))
            ->assertForbidden();

        $this->actingAs($petugas)
            ->get(route('teknisi.work-order'))
            ->assertForbidden();
    }

    public function test_logout_invalidates_the_session_and_returns_to_login(): void
    {
        $petugas = Petugas::factory()->create();

        $this->actingAs($petugas)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_attempts_are_limited_per_email_and_ip(): void
    {
        $petugas = Petugas::factory()->create([
            'email' => 'rate-limit@example.test',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.attempt'), [
                    'email' => $petugas->email,
                    'password' => 'not-the-password',
                ])
                ->assertRedirect(route('login'));
        }

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => $petugas->email,
                'password' => 'not-the-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertStringContainsString(
            'Terlalu banyak percobaan login.',
            session('errors')->first('email'),
        );
    }
}
