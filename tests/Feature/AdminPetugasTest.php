<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Petugas;
use App\Models\WorkOrder;
use Database\Seeders\PetugasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPetugasTest extends TestCase
{
    use RefreshDatabase;

    private Petugas $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Petugas::factory()->create(['idpetugas' => 'PTG001', 'namapetugas' => 'Admin Utama', 'email' => 'admin@perusahaan.co.id']);
    }

    #[DataProvider('peranBukanAdmin')]
    public function test_only_admin_sales_can_manage_accounts(string $role): void
    {
        $petugas = Petugas::factory()->create(['role' => $role]);

        $this->actingAs($petugas)->get(route('admin.petugas.index'))->assertForbidden();
        $this->actingAs($petugas)->post(route('admin.petugas.store'), $this->isian())->assertForbidden();
        $this->actingAs($petugas)->delete(route('admin.petugas.destroy', $this->admin))->assertForbidden();

        $this->assertDatabaseCount('petugas', 2);
    }

    /** @return array<string, array{string}> */
    public static function peranBukanAdmin(): array
    {
        return ['teknisi' => ['teknisi'], 'pimpinan' => ['pimpinan']];
    }

    public function test_admin_creates_an_account_that_can_sign_in(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.petugas.store'), $this->isian(['email' => '  Budi@Perusahaan.co.id ']))
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHas('success');

        $akun = Petugas::query()->where('email', 'budi@perusahaan.co.id')->sole();
        $this->assertSame('PTG002', $akun->idpetugas);
        $this->assertTrue($akun->is_active);
        $this->assertTrue(Hash::check('rahasia123', $akun->password));

        auth()->logout();
        $this->post(route('login.attempt'), ['email' => 'budi@perusahaan.co.id', 'password' => 'rahasia123'])
            ->assertRedirect(route('teknisi.work-order'));
    }

    public function test_new_account_number_follows_the_highest_number_not_the_text_order(): void
    {
        Petugas::factory()->create(['idpetugas' => 'PTG999']);
        Petugas::factory()->create(['idpetugas' => 'PTG1000']);

        $this->actingAs($this->admin)->post(route('admin.petugas.store'), $this->isian());

        $this->assertDatabaseHas('petugas', ['idpetugas' => 'PTG1001', 'email' => 'budi@perusahaan.co.id']);
    }

    /** @param array<string, string> $ubahan */
    #[DataProvider('isianTidakSah')]
    public function test_invalid_input_is_rejected(array $ubahan, string $field): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.petugas.store'), $this->isian($ubahan))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('petugas', 1);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function isianTidakSah(): array
    {
        return [
            'email sudah dipakai' => [['email' => 'admin@perusahaan.co.id'], 'email'],
            'peran tidak dikenal' => [['role' => 'super_admin'], 'role'],
            'password tanpa angka' => [['password' => 'rahasiasekali', 'password_confirmation' => 'rahasiasekali'], 'password'],
            'password terlalu pendek' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password'],
            'ulangi password beda' => [['password_confirmation' => 'lain12345'], 'password'],
            'telepon berisi huruf' => [['notelp' => 'tidak ada'], 'notelp'],
        ];
    }

    public function test_password_errors_are_in_indonesian(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.petugas.store'), $this->isian(['password' => 'abcdefghij', 'password_confirmation' => 'abcdefghij']))
            ->assertSessionHasErrors(['password' => 'Password harus mengandung angka.']);
    }

    public function test_test_account_can_be_turned_into_a_real_one(): void
    {
        $akun = Petugas::factory()->teknisi()->create(['email' => 'teknisi@jayagasindo.test', 'password' => 'Teknisi123!']);

        $this->actingAs($this->admin)->get(route('admin.petugas.index'))->assertSee('1 akun uji coba masih aktif.');

        $this->actingAs($this->admin)
            ->put(route('admin.petugas.update', $akun), $this->isian(['password' => 'rahasia123']))
            ->assertRedirect(route('admin.petugas.index'));

        $akun->refresh();
        $this->assertSame('budi@perusahaan.co.id', $akun->email);
        $this->assertTrue(Hash::check('rahasia123', $akun->password));
        $this->actingAs($this->admin)->get(route('admin.petugas.index'))->assertDontSee('akun uji coba masih aktif');
    }

    public function test_empty_password_on_edit_keeps_the_old_one(): void
    {
        $akun = Petugas::factory()->teknisi()->create();
        $lama = $akun->password;

        $this->actingAs($this->admin)
            ->put(route('admin.petugas.update', $akun), $this->isian(['password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame($lama, $akun->refresh()->password);
    }

    public function test_admin_stays_signed_in_after_changing_their_own_password(): void
    {
        $this->actingAs($this->admin)->get(route('admin.petugas.index'))->assertOk();

        $this->put(route('admin.petugas.update', $this->admin), $this->isian(['role' => 'admin_sales']))
            ->assertSessionHasNoErrors();

        $this->get(route('admin.petugas.index'))->assertOk();
    }

    public function test_password_reset_signs_out_the_other_sessions_of_that_account(): void
    {
        $akun = Petugas::factory()->teknisi()->create();
        $this->actingAs($akun)->get(route('teknisi.work-order'))->assertOk();

        Petugas::query()->findOrFail($akun->idpetugas)->update(['password' => 'penggantinya9']);

        $this->actingAs($akun->fresh())->get(route('teknisi.work-order'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_signing_in_as_another_account_without_logging_out_stays_signed_in(): void
    {
        Petugas::factory()->teknisi()->create(['email' => 'budi@perusahaan.co.id', 'password' => 'rahasia123']);

        $this->post(route('login.attempt'), ['email' => 'admin@perusahaan.co.id', 'password' => 'password']);
        $this->get(route('admin.petugas.index'))->assertOk();

        $this->post(route('login.attempt'), ['email' => 'budi@perusahaan.co.id', 'password' => 'rahasia123']);

        $this->get(route('teknisi.work-order'))->assertOk();
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->admin);

        $this->patch(route('admin.petugas.status', $this->admin))->assertSessionHasErrors('akun');
        $this->delete(route('admin.petugas.destroy', $this->admin))->assertSessionHasErrors('akun');
        $this->put(route('admin.petugas.update', $this->admin), $this->isian(['role' => 'teknisi']))->assertSessionHasErrors('role');

        $this->admin->refresh();
        $this->assertTrue($this->admin->is_active);
        $this->assertSame('admin_sales', $this->admin->role);
    }

    public function test_deactivated_account_cannot_sign_in_and_loses_its_open_session(): void
    {
        $akun = Petugas::factory()->teknisi()->create(['email' => 'budi@perusahaan.co.id', 'password' => 'rahasia123']);

        $this->actingAs($this->admin)->patch(route('admin.petugas.status', $akun))->assertSessionHas('success');
        $this->assertFalse($akun->refresh()->is_active);

        $this->actingAs($akun)->get(route('teknisi.work-order'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.attempt'), ['email' => 'budi@perusahaan.co.id', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->patch(route('admin.petugas.status', $akun));
        $this->assertTrue($akun->refresh()->is_active);
    }

    public function test_technician_with_open_work_order_is_warned_and_keeps_the_role(): void
    {
        $akun = Petugas::factory()->teknisi()->create();
        $this->buatWorkOrder($akun, WorkOrder::STATUS_DITUGASKAN);

        $this->actingAs($this->admin)
            ->put(route('admin.petugas.update', $akun), $this->isian(['role' => 'admin_sales']))
            ->assertSessionHasErrors('role');
        $this->assertSame('teknisi', $akun->refresh()->role);

        $this->patch(route('admin.petugas.status', $akun))
            ->assertSessionHas('success', fn (string $pesan): bool => str_contains($pesan, 'Masih ada 1 Work Order'));
    }

    public function test_unused_account_can_be_deleted(): void
    {
        $akun = Petugas::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.petugas.destroy', $akun))
            ->assertRedirect(route('admin.petugas.index'));

        $this->assertModelMissing($akun);
    }

    public function test_account_with_history_cannot_be_deleted(): void
    {
        $akun = Petugas::factory()->create(['namapetugas' => 'Sudah Menangani']);
        $this->buatLead($akun);

        $this->actingAs($this->admin)->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertDontSee('Hapus<span class="sr-only"> akun Sudah Menangani', false);
        $this->delete(route('admin.petugas.destroy', $akun))->assertSessionHasErrors('akun');

        $this->assertModelExists($akun);
    }

    public function test_list_shows_ten_accounts_per_page_and_filters_by_role(): void
    {
        Petugas::factory()->count(12)->teknisi()->create();

        $semua = $this->actingAs($this->admin)->get(route('admin.petugas.index'));
        $this->assertCount(10, $semua->viewData('akunList'));

        $admin = $this->get(route('admin.petugas.index', ['role' => 'admin_sales']));
        $this->assertSame(['PTG001'], $admin->viewData('akunList')->pluck('idpetugas')->all());
    }

    public function test_seeder_never_overwrites_existing_accounts(): void
    {
        $lama = $this->admin->password;

        $this->seed(PetugasSeeder::class);

        $this->assertDatabaseCount('petugas', 1);
        $this->assertSame($lama, $this->admin->refresh()->password);
        $this->assertSame('admin@perusahaan.co.id', $this->admin->email);
    }

    public function test_seeder_fills_an_empty_database(): void
    {
        config(['seeder.password' => ['admin_sales' => 'AdminUji2026', 'teknisi' => 'TeknisiUji2026', 'pimpinan' => 'PimpinanUji2026']]);
        $this->admin->delete();

        $this->seed(PetugasSeeder::class);

        $this->assertDatabaseCount('petugas', 3);
    }

    public function test_admin_cannot_create_a_leader_account(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.petugas.create'))
            ->assertOk()
            ->assertDontSee('value="pimpinan"', false);

        $this->post(route('admin.petugas.store'), $this->isian(['role' => 'pimpinan']))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('petugas', ['role' => 'pimpinan']);
    }

    public function test_admin_cannot_turn_another_account_into_a_leader(): void
    {
        $akun = Petugas::factory()->teknisi()->create();

        $this->actingAs($this->admin)
            ->put(route('admin.petugas.update', $akun), $this->isian(['role' => 'pimpinan']))
            ->assertSessionHasErrors('role');

        $this->assertSame('teknisi', $akun->refresh()->role);
    }

    public function test_admin_cannot_change_disable_or_delete_a_leader_account(): void
    {
        $pimpinan = Petugas::factory()->create(['role' => 'pimpinan', 'namapetugas' => 'Ibu Pimpinan', 'email' => 'pimpinan@perusahaan.co.id']);
        $lama = $pimpinan->password;

        $this->actingAs($this->admin)->get(route('admin.petugas.index'))
            ->assertOk()
            ->assertSee('Ibu Pimpinan')
            ->assertSee('Pimpinan mengurus akunnya di Profil Saya.')
            ->assertDontSee(route('admin.petugas.edit', $pimpinan), false)
            ->assertDontSee(route('admin.petugas.status', $pimpinan), false);

        $this->get(route('admin.petugas.edit', $pimpinan))->assertForbidden();
        $this->put(route('admin.petugas.update', $pimpinan), $this->isian())->assertForbidden();
        $this->patch(route('admin.petugas.status', $pimpinan))->assertForbidden();
        $this->delete(route('admin.petugas.destroy', $pimpinan))->assertForbidden();

        $pimpinan->refresh();
        $this->assertSame('pimpinan@perusahaan.co.id', $pimpinan->email);
        $this->assertSame($lama, $pimpinan->password);
        $this->assertTrue($pimpinan->is_active);
    }

    /**
     * @param  array<string, string>  $ubahan
     * @return array<string, string>
     */
    private function isian(array $ubahan = []): array
    {
        return [
            'namapetugas' => 'Budi Santoso',
            'email' => 'budi@perusahaan.co.id',
            'notelp' => '081234567890',
            'role' => 'teknisi',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            ...$ubahan,
        ];
    }

    private function buatLead(Petugas $akun): void
    {
        Lead::factory()->create(['ditangani_oleh' => $akun->idpetugas]);
    }

    private function buatWorkOrder(Petugas $akun, string $status): void
    {
        WorkOrder::factory()->create(['idpetugas' => $akun->idpetugas, 'status' => $status]);
    }
}
