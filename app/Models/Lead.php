<?php

namespace App\Models;

use App\Support\BerkodeUrl;
use App\Support\WaktuBisnis;
use App\Support\WhatsApp;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BerkodeUrl, HasFactory;

    public const STATUS_BARU = 'baru';

    public const STATUS_DIHUBUNGI = 'dihubungi';

    public const STATUS_QUOTATION = 'quotation';

    public const STATUS_BATAL = 'batal';

    public const STATUSES = [
        self::STATUS_BARU => 'Baru',
        self::STATUS_DIHUBUNGI => 'Sudah dihubungi',
        self::STATUS_QUOTATION => 'Jadi quotation',
        self::STATUS_BATAL => 'Batal',
    ];

    /** Pesan dari form halaman Kontak: tidak membawa item. */
    public const JENIS_KONTAK = 'kontak';

    public const JENIS = [
        'produk' => 'Produk',
        'jasa' => 'Jasa',
        'campuran' => 'Produk & jasa',
        self::JENIS_KONTAK => 'Pesan kontak',
    ];

    /** Item yang ditulis pada pesan sales; sisanya cukup disebut jumlahnya agar tautan tidak kepanjangan. */
    private const MAKS_ITEM_PESAN = 5;

    protected $table = 'leads';

    protected $fillable = [
        'kode',
        'nama',
        'perusahaan',
        'telepon',
        'email',
        'alamat',
        'catatan',
        'jenis',
        'status',
        'pesan_whatsapp',
        'ip_address',
        'ditangani_oleh',
        'catatan_internal',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(LeadItem::class);
    }

    public function penanganan(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'ditangani_oleh', 'idpetugas');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function scopeBaru(Builder $query): void
    {
        $query->where('status', self::STATUS_BARU);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? ucfirst($this->jenis);
    }

    /**
     * Isi template pesan WhatsApp untuk permintaan ini. Baris yang semua variabelnya kosong dibuang
     * beserta labelnya. Satu kali ganti, jadi isian pemohon tidak ikut ditafsirkan.
     */
    public function susunPesanRfq(string $template): string
    {
        $variabel = $this->variabelPesanRfq();

        return collect(explode("\n", $template))
            ->reject(function (string $baris) use ($variabel): bool {
                $dipakai = array_filter($variabel, fn (string $nama): bool => str_contains($baris, $nama), ARRAY_FILTER_USE_KEY);

                return $dipakai !== [] && implode('', $dipakai) === '';
            })
            ->map(fn (string $baris): string => strtr($baris, $variabel))
            ->implode("\n");
    }

    /** @return array<string, string> Variabel template => isinya untuk permintaan ini. */
    public function variabelPesanRfq(): array
    {
        return [
            '{nama}' => (string) $this->nama,
            '{perusahaan}' => (string) $this->perusahaan,
            '{no_hp}' => (string) $this->telepon,
            '{email}' => (string) $this->email,
            '{alamat}' => (string) $this->alamat,
            '{catatan}' => (string) $this->catatan,
            '{kode}' => (string) $this->kode,
            '{daftar_item}' => $this->items->values()
                ->map(fn (LeadItem $item, int $nomor): string => $item->barisPesanRfq($nomor + 1))
                ->implode("\n"),
        ];
    }

    /** Permintaan karangan yang tidak disimpan, untuk pratinjau di Pengaturan WhatsApp. */
    public static function contohPesanRfq(): self
    {
        $contoh = new self([
            'kode' => 'RFQ-20260101-0001',
            'nama' => 'Nama Pemohon',
            'perusahaan' => 'PT Contoh',
            'telepon' => '081200000000',
            'email' => 'pemohon@contoh.test',
            'alamat' => 'Jalan Contoh 1, Bekasi',
            'catatan' => 'Mohon dikirim minggu depan',
        ]);

        return $contoh->setRelation('items', collect([
            new LeadItem(['nama_barang' => 'Oksigen', 'tipe' => 'produk', 'ukuran' => '6m3', 'qty' => 4, 'satuan_qty' => 'tabung', 'purity' => '99,5%']),
            new LeadItem(['nama_barang' => 'Reparasi Tangki', 'tipe' => 'jasa', 'qty' => 1, 'metode_penyerahan' => LeadItem::METODE_ANTAR, 'keluhan' => 'Bocor di katup']),
        ]));
    }

    /** Teks awal catatan quotation: barang yang membawa isian khusus dari pemohon. */
    public function catatanIsianKhusus(): ?string
    {
        $baris = $this->items->values()
            ->map(fn (LeadItem $item, int $nomor): ?string => $item->satuan_qty || $item->isianKhusus() !== []
                ? $item->barisPesanRfq($nomor + 1, sebutFoto: false)
                : null)
            ->filter();

        return $baris->isEmpty() ? null : $baris->prepend('Rincian permintaan:')->implode("\n");
    }

    /** Tautan WhatsApp ke customer, untuk tindak lanjut oleh sales. */
    public function getTautanHubungiAttribute(): ?string
    {
        $baris = [
            sprintf('Halo %s, kami dari %s menindaklanjuti permintaan penawaran %s.', $this->nama, config('perusahaan.nama'), $this->kode),
        ];

        if ($this->items->isNotEmpty()) {
            array_push($baris, '', 'Daftar permintaan:');

            foreach ($this->items->take(self::MAKS_ITEM_PESAN)->values() as $nomor => $item) {
                $baris[] = $item->barisPesan($nomor + 1);
            }

            $sisa = $this->items->count() - self::MAKS_ITEM_PESAN;

            if ($sisa > 0) {
                $baris[] = "dan {$sisa} item lainnya";
            }
        }

        return WhatsApp::url($this->telepon, implode("\n", $baris));
    }

    public static function buatKode(): string
    {
        $prefix = 'RFQ-'.WaktuBisnis::sekarang()->format('Ymd').'-';

        $terakhir = static::query()
            ->where('kode', 'like', $prefix.'%')
            ->orderByDesc('kode')
            ->value('kode');

        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
