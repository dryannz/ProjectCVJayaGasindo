<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class LeadItem extends Model
{
    public const SATUAN_QTY = [
        'tabung' => 'tabung',
        'm3' => 'm3',
    ];

    public const METODE_JEMPUT = 'jemput';

    public const METODE_ANTAR = 'antar';

    public const METODE_PENYERAHAN = [
        self::METODE_JEMPUT => 'Jemput Tangki ke Lokasi',
        self::METODE_ANTAR => 'Antar Sendiri ke Bengkel',
    ];

    protected $table = 'lead_items';

    protected $fillable = [
        'lead_id',
        'idbarangjasa',
        'nama_barang',
        'tipe',
        'ukuran',
        'unit',
        'label_harga',
        'qty',
        'satuan_qty',
        'purity',
        'alamat_survey',
        'metode_penyerahan',
        'keluhan',
        'foto_tangki',
        'alamat_penjemputan',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /** Satu baris daftar permintaan pada pesan WhatsApp, misal "1. Oksigen (6m3) - 2 tabung". */
    public function barisPesan(int $nomor): string
    {
        // Bila pemohon memilih satuan sendiri, satuan katalog tidak ikut ditulis agar tidak bertentangan.
        $rincian = collect($this->satuan_qty ? [$this->ukuran] : [$this->ukuran, $this->unit])
            ->filter(fn (?string $nilai): bool => filled($nilai) && $nilai !== '-')
            ->implode(', ');

        $satuan = match (true) {
            filled($this->satuan_qty) => $this->satuan_qty,
            $this->tipe === 'jasa' => 'paket/layanan',
            filled($this->unit) && $this->unit !== '-' => $this->unit,
            default => 'unit',
        };

        return sprintf(
            '%d. %s%s - %d %s',
            $nomor,
            $this->nama_barang,
            $rincian !== '' ? " ({$rincian})" : '',
            $this->qty,
            $satuan,
        );
    }

    /**
     * Baris daftar permintaan beserta isian khususnya, tetap satu baris per item
     * (PRD Lampiran A). Foto hanya disebut keberadaannya, tanpa tautan.
     */
    public function barisPesanRfq(int $nomor, bool $sebutFoto = true): string
    {
        $tambahan = collect($this->isianKhusus())
            ->map(fn (string $nilai, string $label): string => $label.': '.Str::squish($nilai))
            ->values();

        if ($sebutFoto && $this->foto_tangki) {
            $tambahan->push('foto tangki tersimpan di sistem');
        }

        return $tambahan->prepend($this->barisPesan($nomor))->implode(', ');
    }

    /** @return array<string, string> Label => nilai, hanya yang diisi pemohon. */
    public function isianKhusus(): array
    {
        return array_filter([
            'Purity' => $this->purity,
            'Alamat survey' => $this->alamat_survey,
            'Metode penyerahan' => self::METODE_PENYERAHAN[$this->metode_penyerahan] ?? null,
            'Keluhan' => $this->keluhan,
            'Alamat penjemputan' => $this->alamat_penjemputan,
        ], fn (?string $nilai): bool => filled($nilai));
    }

    /** Nama berkas foto tangki untuk route admin. */
    public function getNamaFotoTangkiAttribute(): ?string
    {
        return $this->foto_tangki ? basename($this->foto_tangki) : null;
    }
}
