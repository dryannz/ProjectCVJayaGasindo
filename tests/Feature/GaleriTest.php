<?php

namespace Tests\Feature;

use App\Models\Galeri;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GaleriTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->withoutVite();
    }

    private function sebagaiAdmin(): void
    {
        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']));
    }

    /**
     * @param  array<string, mixed>  $ubahan
     * @return array<string, mixed>
     */
    private function data(array $ubahan = []): array
    {
        return array_merge([
            'judul' => 'Instalasi Pipa Gas Pabrik',
            'keterangan' => 'Pemasangan jalur pipa gas.',
            'tanggal' => '2026-11-20',
            'urutan' => 2,
            'is_active' => '1',
        ], $ubahan);
    }

    private function galeriDenganFoto(array $atribut = []): Galeri
    {
        $galeri = Galeri::factory()->create($atribut);
        Storage::disk('public')->put($galeri->foto, 'isi');

        return $galeri;
    }

    public function test_admin_adds_a_photo_and_it_is_stored_as_webp_named_after_the_title(): void
    {
        $this->sebagaiAdmin();

        $this->post(route('admin.galeri.store'), $this->data(['foto' => UploadedFile::fake()->image('IMG_1.jpg', 2000, 1000)]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.galeri.index'));

        $galeri = Galeri::query()->sole();
        $this->assertSame("galeri/instalasi-pipa-gas-pabrik-{$galeri->id}.webp", $galeri->foto);
        $this->assertSame('2026-11-20', $galeri->tanggal->toDateString());
        $this->assertSame(2, $galeri->urutan);
        $this->assertTrue($galeri->is_active);
        $info = getimagesizefromstring(Storage::disk('public')->get($galeri->foto));
        $this->assertSame([1200, 600, 'image/webp'], [$info[0], $info[1], $info['mime']]);
        $this->assertSame([$galeri->foto], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{UploadedFile|null}> */
    public static function fotoDitolak(): array
    {
        return [
            'tanpa foto' => [null],
            'format gif' => [UploadedFile::fake()->image('a.gif')],
            'lebih dari 2 MB' => [UploadedFile::fake()->image('a.jpg')->size(2049)],
            'bukan gambar' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
        ];
    }

    #[DataProvider('fotoDitolak')]
    public function test_invalid_photo_is_rejected(?UploadedFile $foto): void
    {
        $this->sebagaiAdmin();

        $this->post(route('admin.galeri.store'), $this->data(array_filter(['foto' => $foto])))
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('galeri', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_replacing_the_photo_removes_the_old_file(): void
    {
        $this->sebagaiAdmin();
        $galeri = $this->galeriDenganFoto();
        $fotoLama = $galeri->foto;

        $this->put(route('admin.galeri.update', $galeri), $this->data(['foto' => UploadedFile::fake()->image('baru.png', 400, 300)]))
            ->assertSessionHasNoErrors();

        $galeri->refresh();
        $this->assertSame("galeri/instalasi-pipa-gas-pabrik-{$galeri->id}.webp", $galeri->foto);
        $this->assertSame([$galeri->foto], Storage::disk('public')->allFiles());
        Storage::disk('public')->assertMissing($fotoLama);
    }

    public function test_editing_without_a_new_photo_keeps_the_old_one(): void
    {
        $this->sebagaiAdmin();
        $galeri = $this->galeriDenganFoto();
        $fotoLama = $galeri->foto;

        $this->put(route('admin.galeri.update', $galeri), $this->data(['judul' => 'Judul baru', 'urutan' => '']))
            ->assertSessionHasNoErrors();

        $galeri->refresh();
        $this->assertSame(['Judul baru', 0, $fotoLama], [$galeri->judul, $galeri->urutan, $galeri->foto]);
        Storage::disk('public')->assertExists($fotoLama);
    }

    public function test_admin_can_switch_an_item_off_and_on(): void
    {
        $this->sebagaiAdmin();
        $galeri = $this->galeriDenganFoto();

        $this->patch(route('admin.galeri.status', $galeri));
        $this->assertFalse($galeri->refresh()->is_active);

        $this->patch(route('admin.galeri.status', $galeri));
        $this->assertTrue($galeri->refresh()->is_active);
    }

    public function test_deleting_an_item_also_deletes_its_file(): void
    {
        $this->sebagaiAdmin();
        $galeri = $this->galeriDenganFoto();

        $this->delete(route('admin.galeri.destroy', $galeri))->assertRedirect(route('admin.galeri.index'));

        $this->assertModelMissing($galeri);
        Storage::disk('public')->assertMissing($galeri->foto);
    }

    public function test_admin_pages_render(): void
    {
        $this->sebagaiAdmin();
        $galeri = $this->galeriDenganFoto(['judul' => 'Reparasi tangki LPG']);

        $this->get(route('admin.galeri.index'))->assertOk()->assertSee('Reparasi tangki LPG');
        $this->get(route('admin.galeri.create'))->assertOk()->assertSee('Tambah foto galeri');
        $this->get(route('admin.galeri.edit', $galeri))->assertOk()->assertSee('Reparasi tangki LPG');
    }

    /** @return array<string, array{string}> */
    public static function peranDitolak(): array
    {
        return ['teknisi' => ['teknisi'], 'pimpinan' => ['pimpinan']];
    }

    #[DataProvider('peranDitolak')]
    public function test_other_roles_are_forbidden(string $peran): void
    {
        $galeri = $this->galeriDenganFoto();
        $this->actingAs(Petugas::factory()->create(['role' => $peran]));

        $this->get(route('admin.galeri.index'))->assertForbidden();
        $this->get(route('admin.galeri.create'))->assertForbidden();
        $this->get(route('admin.galeri.edit', $galeri))->assertForbidden();
        $this->post(route('admin.galeri.store'), $this->data(['foto' => UploadedFile::fake()->image('a.jpg')]))->assertForbidden();
        $this->put(route('admin.galeri.update', $galeri), $this->data())->assertForbidden();
        $this->patch(route('admin.galeri.status', $galeri))->assertForbidden();
        $this->delete(route('admin.galeri.destroy', $galeri))->assertForbidden();

        $this->assertDatabaseCount('galeri', 1);
        $this->assertTrue($galeri->refresh()->is_active);
        $this->assertSame([$galeri->foto], Storage::disk('public')->allFiles());
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('admin.galeri.index'))->assertRedirect(route('login'));
    }

    public function test_public_page_shows_only_active_items_by_order_then_newest_date(): void
    {
        Galeri::factory()->create(['judul' => 'Urutan dua', 'urutan' => 2, 'tanggal' => '2026-12-01']);
        Galeri::factory()->create(['judul' => 'Urutan satu lama', 'urutan' => 1, 'tanggal' => '2026-01-01']);
        Galeri::factory()->create(['judul' => 'Urutan satu baru', 'urutan' => 1, 'tanggal' => '2026-06-01']);
        Galeri::factory()->nonaktif()->create(['judul' => 'Foto tersembunyi']);

        $this->get('/galeri')
            ->assertOk()
            ->assertSeeInOrder(['Urutan satu baru', 'Urutan satu lama', 'Urutan dua'])
            ->assertDontSee('Foto tersembunyi')
            ->assertDontSee('segera ditambahkan');
    }

    public function test_public_photo_uses_the_title_as_alt_and_loads_lazily(): void
    {
        $galeri = Galeri::factory()->create(['judul' => 'Instalasi "header" gas']);

        $html = $this->get('/galeri')->getContent();

        preg_match_all('#<img[^>]*src="[^"]*'.preg_quote($galeri->foto, '#').'"[^>]*>#', $html, $cocok);
        $this->assertCount(1, $cocok[0]);
        $this->assertStringContainsString('alt="Instalasi &quot;header&quot; gas"', $cocok[0][0]);
        $this->assertStringContainsString('loading="lazy"', $cocok[0][0]);
    }

    public function test_public_page_without_items_shows_a_short_note_and_no_photo(): void
    {
        Galeri::factory()->nonaktif()->create();

        $html = $this->get('/galeri')->assertOk()->assertSee('Dokumentasi proyek segera ditambahkan.')->getContent();

        $this->assertStringNotContainsString('galeri/', str_replace(url('/galeri'), '', $html));
        $this->assertStringNotContainsString('bg-gradient-to-br', $html);
    }
}
