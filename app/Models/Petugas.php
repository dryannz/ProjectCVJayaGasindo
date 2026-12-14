<?php

namespace App\Models;

use App\Support\BerkodeUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Petugas extends Authenticatable
{
    use BerkodeUrl, HasFactory, Notifiable;

    /** @var array<string, string> */
    public const ROLES = [
        'admin_sales' => 'Admin / Sales',
        'teknisi' => 'Teknisi',
        'pimpinan' => 'Pimpinan',
    ];

    public const ROLE_PIMPINAN = 'pimpinan';

    /** Relasi yang mencatat petugas sebagai pembuat atau penanggung jawab data. */
    public const RELASI_RIWAYAT = ['po', 'quotations', 'stokMutasi', 'workOrders', 'suratJalans', 'invoices', 'leadsDitangani'];

    protected $table = 'petugas';

    protected $primaryKey = 'idpetugas';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'idpetugas',
        'namapetugas',
        'notelp',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Peran yang boleh dibuat dan diubah oleh Admin / Sales lewat aplikasi.
     *
     * @return array<string, string>
     */
    public static function rolesDikelolaAdmin(): array
    {
        return Arr::except(self::ROLES, self::ROLE_PIMPINAN);
    }

    /** Akun pimpinan mengawasi Admin / Sales, sehingga tidak boleh diubah olehnya. */
    public function terlindungi(): bool
    {
        return $this->role === self::ROLE_PIMPINAN;
    }

    public function po(): HasMany
    {
        return $this->hasMany(Po::class, 'idpetugas', 'idpetugas');
    }

    public function stokMutasi(): HasMany
    {
        return $this->hasMany(StokMutasi::class, 'idpetugas', 'idpetugas');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'idpetugas', 'idpetugas');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'idpetugas', 'idpetugas');
    }

    public function suratJalans(): HasMany
    {
        return $this->hasMany(SuratJalan::class, 'idpetugas', 'idpetugas');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'idpetugas', 'idpetugas');
    }

    public function leadsDitangani(): HasMany
    {
        return $this->hasMany(Lead::class, 'ditangani_oleh', 'idpetugas');
    }

    /** Akun yang sudah tercatat pada data tidak boleh dihapus agar riwayatnya tetap jelas. */
    public function punyaRiwayat(): bool
    {
        if (! array_key_exists('po_exists', $this->attributes)) {
            $this->loadExists(self::RELASI_RIWAYAT);
        }

        return collect(self::RELASI_RIWAYAT)
            ->contains(fn (string $relasi): bool => (bool) $this->getAttribute(Str::snake($relasi).'_exists'));
    }

    public function jumlahWorkOrderBelumSelesai(): int
    {
        return $this->workOrders()
            ->whereNotIn('status', [WorkOrder::STATUS_SELESAI, WorkOrder::STATUS_DIBATALKAN])
            ->count();
    }

    /** Alamat berakhiran .test tidak bisa dipakai sungguhan: akun bawaan untuk uji coba. */
    public function isAkunContoh(): bool
    {
        return Str::endsWith(Str::lower($this->email), '.test');
    }
}
