<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function semuaPeran(): array
    {
        return [
            'admin sales' => ['admin_sales', 'admin.dashboard'],
            'teknisi' => ['teknisi', 'teknisi.work-order'],
            'pimpinan' => ['pimpinan', 'pimpinan.dashboard'],
        ];
    }

    #[DataProvider('semuaPeran')]
    public function test_each_role_sees_their_profile_and_a_header_link_to_it(string $role, string $beranda): void
    {
        $akun = Petugas::factory()->create(['role' => $role, 'namapetugas' => 'Dewi Lestari']);

        $this->actingAs($akun)->get(route('akun.show'))
            ->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee($akun->idpetugas)
            ->assertSee($akun->email)
            ->assertSee($akun->notelp)
            ->assertSee(Petugas::ROLES[$role])
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="role"', false);

        $this->get(route($beranda))
            ->assertOk()
            ->assertSee('href="'.route('akun.show').'"', false);
    }

    #[DataProvider('semuaPeran')]
    public function test_each_role_can_change_their_name_and_phone(string $role): void
    {
        $akun = Petugas::factory()->create(['role' => $role]);

        $this->actingAs($akun)
            ->put(route('akun.update'), ['namapetugas' => 'Nama Baru', 'notelp' => '081299998888'])
            ->assertRedirect(route('akun.show'))
            ->assertSessionHas('success');

        $this->assertSame(['Nama Baru', '081299998888'], [$akun->refresh()->namapetugas, $akun->notelp]);
        $this->get(route('akun.show'))->assertSee('Profil berhasil diperbarui.');
    }

    public function test_protected_fields_are_ignored_even_when_sent(): void
    {
        $akun = Petugas::factory()->teknisi()->create(['email' => 'asli@perusahaan.co.id']);
        $id = $akun->idpetugas;

        $this->actingAs($akun)->put(route('akun.update'), [
            'namapetugas' => 'Nama Baru',
            'notelp' => '081299998888',
            'email' => 'palsu@perusahaan.co.id',
            'role' => 'admin_sales',
            'is_active' => 0,
            'idpetugas' => 'PTG0000',
        ])->assertSessionHasNoErrors();

        $akun = Petugas::query()->findOrFail($id);
        $this->assertSame(['asli@perusahaan.co.id', 'teknisi', true], [$akun->email, $akun->role, $akun->is_active]);
    }

    public function test_invalid_name_or_phone_is_rejected(): void
    {
        $akun = Petugas::factory()->create();

        $this->actingAs($akun)
            ->put(route('akun.update'), ['namapetugas' => '', 'notelp' => 'bukan nomor'])
            ->assertSessionHasErrors(['namapetugas' => 'Nama petugas wajib diisi.', 'notelp']);
    }

    #[DataProvider('semuaPeran')]
    public function test_each_role_can_change_their_password_and_stays_signed_in(string $role, string $beranda): void
    {
        $akun = Petugas::factory()->create(['role' => $role, 'password' => 'lama12345']);
        $akun->forceFill(['remember_token' => 'token-lama'])->save();
        $this->post(route('login.attempt'), ['email' => $akun->email, 'password' => 'lama12345']);

        $this->put(route('akun.password'), $this->isianPassword())
            ->assertRedirect(route('akun.show'))
            ->assertSessionHas('success');

        $akun->refresh();
        $this->assertTrue(Hash::check('baru98765', $akun->password));
        $this->assertNotSame('token-lama', $akun->remember_token);

        // Sesi yang sedang dipakai tetap masuk.
        $this->get(route($beranda))->assertOk();
        $this->assertAuthenticated();
    }

    public function test_remember_me_keeps_working_on_the_device_that_changed_the_password(): void
    {
        $akun = Petugas::factory()->create(['password' => 'lama12345']);
        $cookie = Auth::guard('web')->getRecallerName();

        $response = $this->actingAs($akun)
            ->withCookie($cookie, 'cookie-lama')
            ->put(route('akun.password'), $this->isianPassword());

        $response->assertCookie($cookie);
        $this->assertStringContainsString($akun->refresh()->getRememberToken(), $response->getCookie($cookie)->getValue());
    }

    public function test_changing_the_password_does_not_turn_on_remember_me(): void
    {
        $akun = Petugas::factory()->create(['password' => 'lama12345']);

        $this->actingAs($akun)
            ->put(route('akun.password'), $this->isianPassword())
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    public function test_a_session_holding_the_old_password_is_signed_out(): void
    {
        $akun = Petugas::factory()->teknisi()->create(['password' => 'lama12345']);
        $this->actingAs($akun)->get(route('teknisi.work-order'))->assertOk();
        $hashLama = session()->get('password_hash_web');

        $this->put(route('akun.password'), $this->isianPassword())->assertSessionHasNoErrors();
        $this->assertNotSame($hashLama, session()->get('password_hash_web'));

        // Perangkat lain masih menyimpan hash lama di sesinya.
        $this->withSession(['password_hash_web' => $hashLama])
            ->get(route('teknisi.work-order'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @param array<string, string> $ubahan */
    #[DataProvider('passwordDitolak')]
    public function test_invalid_password_change_is_rejected(array $ubahan, string $field, string $pesan): void
    {
        $akun = Petugas::factory()->create(['password' => 'lama12345']);

        $this->actingAs($akun)
            ->put(route('akun.password'), $this->isianPassword($ubahan))
            ->assertSessionHasErrors([$field => $pesan]);

        $this->assertTrue(Hash::check('lama12345', $akun->refresh()->password));
    }

    /** @return array<string, array{array<string, string>, string, string}> */
    public static function passwordDitolak(): array
    {
        $sama = fn (string $nilai): array => ['password' => $nilai, 'password_confirmation' => $nilai];

        return [
            'password lama salah' => [['current_password' => 'keliru123'], 'current_password', 'Password lama tidak cocok.'],
            'password lama kosong' => [['current_password' => ''], 'current_password', 'Password lama wajib diisi.'],
            'konfirmasi beda' => [['password_confirmation' => 'lain98765'], 'password', 'Ulangi password baru tidak sama.'],
            'sama dengan yang lama' => [$sama('lama12345'), 'password', 'Password baru harus berbeda dari password lama.'],
            'terlalu pendek' => [$sama('ab12'), 'password', 'Password baru minimal 8 karakter.'],
            'tanpa angka' => [$sama('tanpaangka'), 'password', 'Password baru harus mengandung angka.'],
            'tanpa huruf' => [$sama('1234567890'), 'password', 'Password baru harus mengandung huruf.'],
        ];
    }

    public function test_password_change_is_limited_to_five_attempts_per_minute(): void
    {
        $akun = Petugas::factory()->create(['password' => 'lama12345']);
        $this->actingAs($akun);

        foreach (range(1, 5) as $percobaan) {
            $this->put(route('akun.password'), $this->isianPassword(['current_password' => 'tebakan1']))
                ->assertSessionHasErrors('current_password');
        }

        $this->put(route('akun.password'), $this->isianPassword())->assertTooManyRequests();
        $this->assertTrue(Hash::check('lama12345', $akun->refresh()->password));
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('akun.show'))->assertRedirect(route('login'));
        $this->put(route('akun.update'), [])->assertRedirect(route('login'));
        $this->put(route('akun.password'), [])->assertRedirect(route('login'));
    }

    #[DataProvider('semuaPeran')]
    public function test_deactivated_accounts_are_rejected(string $role): void
    {
        $akun = Petugas::factory()->nonaktif()->create(['role' => $role, 'namapetugas' => 'Nama Lama', 'password' => 'lama12345']);

        $this->actingAs($akun)->get(route('akun.show'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($akun)->put(route('akun.update'), ['namapetugas' => 'Nama Baru', 'notelp' => '081299998888'])->assertRedirect(route('login'));
        $this->actingAs($akun)->put(route('akun.password'), $this->isianPassword())->assertRedirect(route('login'));

        $akun->refresh();
        $this->assertSame('Nama Lama', $akun->namapetugas);
        $this->assertTrue(Hash::check('lama12345', $akun->password));
    }

    /**
     * @param  array<string, string>  $ubahan
     * @return array<string, string>
     */
    private function isianPassword(array $ubahan = []): array
    {
        return [
            'current_password' => 'lama12345',
            'password' => 'baru98765',
            'password_confirmation' => 'baru98765',
            ...$ubahan,
        ];
    }
}
