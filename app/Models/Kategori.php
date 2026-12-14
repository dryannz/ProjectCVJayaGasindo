<?php

namespace App\Models;

use Database\Factories\KategoriFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory;

    public const JENIS_UMUM = 'umum';

    public const JENIS_GAS = 'gas';

    public const JENIS_INSTALASI = 'instalasi';

    public const JENIS_REPARASI = 'reparasi';

    /** Menentukan isian khusus yang diminta form RFQ untuk barang di kategori ini. */
    public const JENIS_RFQ = [
        self::JENIS_UMUM => 'Umum (tanpa isian khusus)',
        self::JENIS_GAS => 'Gas: satuan jumlah dan purity',
        self::JENIS_INSTALASI => 'Jasa instalasi: alamat survey',
        self::JENIS_REPARASI => 'Jasa reparasi: penyerahan, keluhan, foto',
    ];

    protected $table = 'kategori';

    protected $fillable = [
        'nama',
        'slug',
        'urutan',
        'jenis_rfq',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    public function barangJasa(): HasMany
    {
        return $this->hasMany(BarangJasa::class, 'kategori_id');
    }

    public function barangJasaAktif(): HasMany
    {
        return $this->hasMany(BarangJasa::class, 'kategori_id')->where('is_active', true);
    }
}
