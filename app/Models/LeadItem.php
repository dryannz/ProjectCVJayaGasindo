<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadItem extends Model
{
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

    /** Satu baris daftar permintaan pada pesan WhatsApp, misal "1. Oksigen (6m3) - 2 unit". */
    public function barisPesan(int $nomor): string
    {
        $rincian = collect([$this->ukuran, $this->unit])
            ->filter(fn (?string $nilai): bool => filled($nilai) && $nilai !== '-')
            ->implode(', ');

        return sprintf(
            '%d. %s%s - %d %s',
            $nomor,
            $this->nama_barang,
            $rincian !== '' ? " ({$rincian})" : '',
            $this->qty,
            $this->tipe === 'jasa' ? 'paket/layanan' : ($this->unit && $this->unit !== '-' ? $this->unit : 'unit'),
        );
    }
}
