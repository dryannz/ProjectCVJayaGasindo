<?php

namespace App\Models;

use App\Support\BerkodeUrl;
use App\Support\WaktuBisnis;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BerkodeUrl, HasFactory;

    public const STATUS_BELUM_LUNAS = 'belum_lunas';

    public const STATUS_LUNAS = 'lunas';

    public const STATUSES = [
        self::STATUS_BELUM_LUNAS => 'Belum lunas',
        self::STATUS_LUNAS => 'Lunas',
    ];

    protected $table = 'invoice';

    protected $primaryKey = 'invno';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'invno',
        'idpetugas',
        'date',
        'jatuh_tempo',
        'location',
        'project',
        'attn',
        'rev',
        'subtotal',
        'discount',
        'diskon_persen',
        'kena_ppn',
        'ppn_persen',
        'ppn',
        'kena_pph',
        'pph_persen',
        'pph',
        'pono',
        'total',
        'status_bayar',
        'tgl_lunas',
        'tgl_bast',
        'syarat_pembayaran',
        'catatan_pembayaran',
        'dibatalkan_at',
        'alasan_batal',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'jatuh_tempo' => 'date',
            'subtotal' => 'decimal:0',
            'discount' => 'decimal:0',
            'diskon_persen' => 'decimal:2',
            'kena_ppn' => 'boolean',
            'ppn_persen' => 'decimal:2',
            'ppn' => 'decimal:0',
            'kena_pph' => 'boolean',
            'pph_persen' => 'decimal:2',
            'pph' => 'decimal:0',
            'total' => 'decimal:0',
            'tgl_lunas' => 'date',
            'tgl_bast' => 'date',
            'dibatalkan_at' => 'datetime',
        ];
    }

    public function po(): BelongsTo
    {
        return $this->belongsTo(Po::class, 'pono', 'pono');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class, 'idpetugas', 'idpetugas');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailInvoice::class, 'invno', 'invno');
    }

    public function suratJalans(): BelongsToMany
    {
        return $this->belongsToMany(
            SuratJalan::class,
            'detail_invoice_sj',
            'invno',
            'nosuratjalan',
            'invno',
            'nosuratjalan',
        );
    }

    public function isCancelled(): bool
    {
        return $this->dibatalkan_at !== null;
    }

    public function isPaid(): bool
    {
        return $this->status_bayar === self::STATUS_LUNAS;
    }

    public function isOverdue(): bool
    {
        return ! $this->isCancelled()
            && ! $this->isPaid()
            && $this->jatuh_tempo !== null
            && $this->jatuh_tempo->isBefore(WaktuBisnis::hariIni());
    }

    public function canEdit(): bool
    {
        return ! $this->isCancelled() && ! $this->isPaid();
    }

    public function getLabelStatusAttribute(): string
    {
        if ($this->isCancelled()) {
            return 'Dibatalkan';
        }

        return self::STATUSES[$this->status_bayar] ?? ucfirst(str_replace('_', ' ', $this->status_bayar));
    }

    public function getStatusClassAttribute(): string
    {
        if ($this->isCancelled()) {
            return 'bg-red-100 text-red-800';
        }

        return match ($this->status_bayar) {
            self::STATUS_LUNAS => 'bg-emerald-100 text-emerald-800',
            default => 'bg-yellow-100 text-yellow-900',
        };
    }

    public function getDaysOverdueAttribute(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->jatuh_tempo->diffInDays(WaktuBisnis::hariIni());
    }
}
