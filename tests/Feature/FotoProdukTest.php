<?php

namespace Tests\Feature;

use App\Models\BarangJasa;
use App\Models\Petugas;
use App\Support\FotoProduk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class FotoProdukTest extends TestCase
{
    use RefreshDatabase;

    private const MERAH = [220, 30, 30];

    private const HIJAU = [30, 180, 30];

    private const BIRU = [30, 30, 220];

    private const KUNING = [230, 220, 30];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(Petugas::factory()->create(['role' => 'admin_sales']));
    }

    /**
     * @param  array<string, mixed>  $ubahan
     * @return array<string, mixed>
     */
    private function data(array $ubahan = []): array
    {
        return array_merge([
            'tipe' => 'fisik',
            'nama_barang' => 'Tabung Gas 12 kg',
            'ukuran' => '12 kg',
            'unit' => 'unit',
            'mode_harga' => 'fix',
            'price' => 500000,
            'stok' => 4,
        ], $ubahan);
    }

    private function unggah(UploadedFile $foto): BarangJasa
    {
        $this->post(route('admin.produk.store'), $this->data(['gambar' => $foto]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.produk.index'));

        return BarangJasa::query()->orderByDesc('idbarangjasa')->firstOrFail();
    }

    private function ganti(BarangJasa $produk, UploadedFile $foto): string
    {
        $this->put(route('admin.produk.update', $produk), $this->data(['gambar' => $foto]))
            ->assertSessionHasNoErrors();

        return (string) $produk->refresh()->gambar;
    }

    /** @return array{0: int, 1: int, mime: string} */
    private function info(string $path): array
    {
        return getimagesizefromstring(Storage::disk('public')->get($path));
    }

    public function test_png_is_stored_as_webp_named_after_the_product_and_at_most_1200_px(): void
    {
        $produk = $this->unggah(UploadedFile::fake()->image('IMG_0001.png', 2000, 1000));

        $this->assertSame('produk/tabung-gas-12-kg-brg-0001.webp', $produk->gambar);
        $this->assertSame([1200, 600], array_slice($this->info($produk->gambar), 0, 2));
        $this->assertSame('image/webp', $this->info($produk->gambar)['mime']);
        $this->assertSame(['produk/tabung-gas-12-kg-brg-0001.webp'], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{string}> */
    public static function format(): array
    {
        return ['jpg' => ['foto.jpg'], 'jpeg' => ['foto.jpeg'], 'png' => ['foto.png'], 'webp' => ['foto.webp']];
    }

    #[DataProvider('format')]
    public function test_every_accepted_format_becomes_webp_without_enlarging_small_photos(string $nama): void
    {
        $produk = $this->unggah(UploadedFile::fake()->image($nama, 300, 200));

        $this->assertStringEndsWith('.webp', $produk->gambar);
        $this->assertSame([300, 200], array_slice($this->info($produk->gambar), 0, 2));
        $this->assertSame('image/webp', $this->info($produk->gambar)['mime']);
    }

    public function test_tall_photo_is_limited_by_its_height(): void
    {
        $produk = $this->unggah(UploadedFile::fake()->image('tinggi.jpg', 900, 1800));

        $this->assertSame([600, 1200], array_slice($this->info($produk->gambar), 0, 2));
    }

    /** @return array<string, array{int, bool}> */
    public static function jenisPng(): array
    {
        return [
            'alpha, diperkecil' => [2400, false],
            'alpha, ukuran asli' => [400, false],
            'palet, ukuran asli' => [400, true],
            'palet, diperkecil' => [2400, true],
        ];
    }

    #[DataProvider('jenisPng')]
    public function test_png_transparency_is_kept(int $lebar, bool $palet): void
    {
        $gambar = $palet ? imagecreate($lebar, 100) : imagecreatetruecolor($lebar, 100);
        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);
        imagefill($gambar, 0, 0, imagecolorallocatealpha($gambar, 0, 0, 0, 127));
        imagefilledrectangle($gambar, intdiv($lebar, 2), 0, $lebar - 1, 99, imagecolorallocatealpha($gambar, 220, 30, 30, 0));

        $produk = $this->unggah($this->berkasPng($gambar));
        $hasil = imagecreatefromstring(Storage::disk('public')->get($produk->gambar));
        $alpha = fn (int $x): int => imagecolorsforindex($hasil, imagecolorat($hasil, $x, 20))['alpha'];

        $this->assertSame(127, $alpha(10));
        $this->assertSame(0, $alpha(imagesx($hasil) - 10));
    }

    public function test_rgb_png_with_a_transparent_colour_key_stays_transparent(): void
    {
        $gambar = imagecreatetruecolor(400, 100);
        $kunci = imagecolorallocate($gambar, 255, 0, 255);
        imagefill($gambar, 0, 0, $kunci);
        imagefilledrectangle($gambar, 200, 0, 399, 99, imagecolorallocate($gambar, 220, 30, 30));
        imagecolortransparent($gambar, $kunci);

        $produk = $this->unggah($this->berkasPng($gambar));
        $hasil = imagecreatefromstring(Storage::disk('public')->get($produk->gambar));

        $this->assertSame(127, imagecolorsforindex($hasil, imagecolorat($hasil, 10, 20))['alpha']);
        $this->assertSame(0, imagecolorsforindex($hasil, imagecolorat($hasil, 390, 20))['alpha']);
    }

    private function berkasPng(\GdImage $gambar): UploadedFile
    {
        ob_start();
        imagepng($gambar);

        return UploadedFile::fake()->createWithContent('transparan.png', (string) ob_get_clean());
    }

    /**
     * Nilai EXIF Orientation dan warna pojok yang harus terlihat: kiri atas, kanan atas, kiri bawah, kanan bawah.
     *
     * @return array<string, array{int, array<int, array<int, int>>}>
     */
    public static function orientasi(): array
    {
        [$a, $b, $c, $d] = [self::MERAH, self::HIJAU, self::BIRU, self::KUNING];

        return [
            'normal' => [1, [$a, $b, $c, $d]],
            'cermin mendatar' => [2, [$b, $a, $d, $c]],
            'terbalik' => [3, [$d, $c, $b, $a]],
            'cermin tegak' => [4, [$c, $d, $a, $b]],
            'transpose' => [5, [$a, $c, $b, $d]],
            'putar kanan' => [6, [$c, $a, $d, $b]],
            'transverse' => [7, [$d, $b, $c, $a]],
            'putar kiri' => [8, [$b, $d, $a, $c]],
        ];
    }

    /** @param  array<int, array<int, int>>  $pojok */
    #[DataProvider('orientasi')]
    public function test_phone_photo_is_turned_upright_from_its_exif_orientation(int $orientasi, array $pojok): void
    {
        $gambar = imagecreatetruecolor(400, 200);

        foreach ([[0, 0, self::MERAH], [200, 0, self::HIJAU], [0, 100, self::BIRU], [200, 100, self::KUNING]] as [$x, $y, $warna]) {
            imagefilledrectangle($gambar, $x, $y, $x + 199, $y + 99, imagecolorallocate($gambar, ...$warna));
        }

        ob_start();
        imagejpeg($gambar, null, 95);
        $jpeg = (string) ob_get_clean();
        // Segmen APP1 minimal: header TIFF dengan satu entri, tag 0x0112 (Orientation).
        $exif = "Exif\0\0II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientasi, 0).pack('V', 0);
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $produk = $this->unggah(UploadedFile::fake()->createWithContent('hp.jpg', $jpeg));
        $hasil = imagecreatefromstring(Storage::disk('public')->get($produk->gambar));
        [$lebar, $tinggi] = [imagesx($hasil), imagesy($hasil)];

        $this->assertSame($orientasi >= 5 ? [200, 400] : [400, 200], [$lebar, $tinggi]);

        $titik = [[20, 20], [$lebar - 20, 20], [20, $tinggi - 20], [$lebar - 20, $tinggi - 20]];

        foreach ($titik as $urutan => [$x, $y]) {
            $warna = imagecolorsforindex($hasil, imagecolorat($hasil, $x, $y));
            $this->assertEqualsWithDelta($pojok[$urutan], [$warna['red'], $warna['green'], $warna['blue']], 30, "pojok {$urutan}");
        }
    }

    public function test_replaced_photo_is_deleted_and_no_file_name_is_reused(): void
    {
        $produk = $this->unggah(UploadedFile::fake()->image('satu.png'));
        $pertama = $produk->gambar;
        $kedua = $this->ganti($produk, UploadedFile::fake()->image('dua.png'));
        $ketiga = $this->ganti($produk, UploadedFile::fake()->image('tiga.png'));

        $this->assertMatchesRegularExpression('#\Aproduk/tabung-gas-12-kg-brg-0001-[a-z0-9]{6}\.webp\z#', $kedua);
        $this->assertCount(3, array_unique([$pertama, $kedua, $ketiga]));
        $this->assertSame([$ketiga], Storage::disk('public')->allFiles());
    }

    public function test_replacing_a_photo_stored_before_this_change_gives_the_clean_name(): void
    {
        Storage::disk('public')->put('produk/s3K95ZuSabhRPkl0.jpg', 'lama');
        $produk = BarangJasa::factory()->create(['idbarangjasa' => 'BRG-0007', 'gambar' => 'produk/s3K95ZuSabhRPkl0.jpg']);

        $baru = $this->ganti($produk, UploadedFile::fake()->image('baru.jpg'));

        $this->assertSame('produk/tabung-gas-12-kg-brg-0007.webp', $baru);
        $this->assertSame([$baru], Storage::disk('public')->allFiles());
    }

    public function test_a_name_already_taken_by_another_file_is_not_overwritten(): void
    {
        Storage::disk('public')->put('produk/tabung-gas-12-kg-brg-0001.webp', 'milik lain');

        $produk = $this->unggah(UploadedFile::fake()->image('baru.png'));

        $this->assertNotSame('produk/tabung-gas-12-kg-brg-0001.webp', $produk->gambar);
        $this->assertSame('milik lain', Storage::disk('public')->get('produk/tabung-gas-12-kg-brg-0001.webp'));
        Storage::disk('public')->assertExists($produk->gambar);
    }

    public function test_very_long_product_name_gives_a_short_enough_file_name(): void
    {
        $nama = str_repeat('Regulator Tekanan Tinggi ', 10);

        $this->post(route('admin.produk.store'), $this->data(['nama_barang' => $nama, 'gambar' => UploadedFile::fake()->image('a.png')]))
            ->assertSessionHasNoErrors();

        $path = BarangJasa::query()->firstOrFail()->gambar;

        $this->assertLessThanOrEqual(130, strlen($path));
        $this->assertStringEndsWith('-brg-0001.webp', $path);
        $this->assertStringNotContainsString('--', $path);
    }

    public function test_removing_the_photo_or_the_product_deletes_the_file(): void
    {
        // Produk dengan riwayat stok tidak bisa dihapus (kunci asing), jadi pakai yang belum punya.
        $produk = BarangJasa::factory()->create(['idbarangjasa' => 'BRG-0001']);
        $this->ganti($produk, UploadedFile::fake()->image('a.png'));

        $this->put(route('admin.produk.update', $produk), $this->data(['hapus_gambar' => 1]))->assertSessionHasNoErrors();

        $this->assertNull($produk->refresh()->gambar);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->ganti($produk, UploadedFile::fake()->image('b.png'));
        $this->delete(route('admin.produk.destroy', $produk))->assertRedirect(route('admin.produk.index'));

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{\Closure(): UploadedFile}> */
    public static function berkasDitolak(): array
    {
        return [
            'bukan gambar berekstensi png' => [fn () => UploadedFile::fake()->createWithContent('palsu.png', 'bukan gambar')],
            'gif' => [fn () => UploadedFile::fake()->image('a.gif')],
            'lebih dari 2 MB' => [fn () => UploadedFile::fake()->image('a.jpg')->size(2049)],
            'terlalu lebar' => [fn () => UploadedFile::fake()->image('a.png', 4625, 10)],
            'terlalu tinggi' => [fn () => UploadedFile::fake()->image('a.png', 10, 4625)],
            'isi terpotong' => [function (): UploadedFile {
                $utuh = UploadedFile::fake()->image('a.png', 200, 200)->getContent();

                return UploadedFile::fake()->createWithContent('rusak.png', substr($utuh, 0, 60));
            }],
        ];
    }

    #[DataProvider('berkasDitolak')]
    public function test_invalid_file_is_rejected_without_saving_anything(\Closure $berkas): void
    {
        $this->post(route('admin.produk.store'), $this->data(['gambar' => $berkas()]))
            ->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('barang_jasa', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    #[DataProvider('berkasDitolak')]
    public function test_invalid_replacement_keeps_the_old_photo(\Closure $berkas): void
    {
        $produk = $this->unggah(UploadedFile::fake()->image('a.png'));
        $lama = $produk->gambar;

        $this->put(route('admin.produk.update', $produk), $this->data(['gambar' => $berkas()]))
            ->assertSessionHasErrors('gambar');

        $this->assertSame($lama, $produk->refresh()->gambar);
        $this->assertSame([$lama], Storage::disk('public')->allFiles());
    }

    /** Proses terpisah: kehabisan memori mematikan PHP, dan batasnya harus sama dengan server. */
    #[RunInSeparateProcess]
    public function test_largest_allowed_png_is_processed_on_a_128_mb_server(): void
    {
        ini_set('memory_limit', '128M');
        $sisi = FotoProduk::SISI_MAKS_UNGGAH;

        $produk = $this->unggah(UploadedFile::fake()->createWithContent('besar.png', $this->pngRgba($sisi)));

        $this->assertSame([1200, 1200], array_slice($this->info($produk->gambar), 0, 2));
    }

    /** PNG RGBA persegi yang ditulis baris demi baris, supaya pembuatannya sendiri hemat memori. */
    private function pngRgba(int $sisi): string
    {
        $potongan = fn (string $jenis, string $isi): string => pack('N', strlen($isi)).$jenis.$isi.pack('N', crc32($jenis.$isi));
        $deflate = deflate_init(ZLIB_ENCODING_DEFLATE);
        $baris = "\0".str_repeat("\x80", $sisi * 4);
        $data = '';

        for ($y = 0; $y < $sisi; $y++) {
            $data .= deflate_add($deflate, $baris, ZLIB_NO_FLUSH);
        }

        $data .= deflate_add($deflate, '', ZLIB_FINISH);

        return "\x89PNG\r\n\x1a\n"
            .$potongan('IHDR', pack('NNCCCCC', $sisi, $sisi, 8, 6, 0, 0, 0))
            .$potongan('IDAT', $data)
            .$potongan('IEND', '');
    }

    public function test_catalogue_alt_text_is_the_product_name(): void
    {
        $produk = $this->unggah(UploadedFile::fake()->image('a.png'));
        $url = Storage::disk('public')->url($produk->gambar);

        foreach ([route('katalog.index'), route('katalog.produk', $produk)] as $halaman) {
            $this->get($halaman)
                ->assertOk()
                ->assertSee('<img src="'.$url.'" alt="Tabung Gas 12 kg"', false);
        }
    }
}
