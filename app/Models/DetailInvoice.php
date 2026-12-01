<?php

namespace App\Models;

use Database\Factories\DetailInvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailInvoice extends Model
{
    /** @use HasFactory<DetailInvoiceFactory> */
    use HasFactory;

    protected $table = 'detail_invoice';

    protected $fillable = [
        'invno',
        'detail_po_id',
        'detail_surat_jalan_id',
        'detail_work_order_id',
        'nama_barang',
        'unit',
        'qty',
        'harga_satuan',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'detail_po_id' => 'integer',
            'detail_surat_jalan_id' => 'integer',
            'detail_work_order_id' => 'integer',
            'qty' => 'integer',
            'harga_satuan' => 'decimal:0',
            'jumlah' => 'decimal:0',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invno', 'invno');
    }

    public function detailPo(): BelongsTo
    {
        return $this->belongsTo(DetailPo::class, 'detail_po_id');
    }

    public function detailSuratJalan(): BelongsTo
    {
        return $this->belongsTo(DetailSuratJalan::class, 'detail_surat_jalan_id');
    }

    public function detailWorkOrder(): BelongsTo
    {
        return $this->belongsTo(DetailWorkOrder::class, 'detail_work_order_id');
    }

    public function getSourceTypeAttribute(): string
    {
        return $this->detail_surat_jalan_id !== null ? 'surat_jalan' : 'work_order';
    }

    public function getSourceIdAttribute(): int
    {
        return (int) ($this->detail_surat_jalan_id ?? $this->detail_work_order_id);
    }
}
