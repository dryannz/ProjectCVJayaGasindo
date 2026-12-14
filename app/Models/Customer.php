<?php

namespace App\Models;

use App\Support\BerkodeUrl;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BerkodeUrl, HasFactory;

    protected $table = 'customer';

    protected $primaryKey = 'idcust';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'idcust',
        'notelp_pt',
        'nama_pt',
        'kode_singkat',
        'alamat_pt',
        'pic',
    ];

    public function hargaKhusus(): HasMany
    {
        return $this->hasMany(HargaKhusus::class, 'idcust', 'idcust');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'idcust', 'idcust');
    }

    public function po(): HasMany
    {
        return $this->hasMany(Po::class, 'idcust', 'idcust');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'idcust', 'idcust');
    }
}
