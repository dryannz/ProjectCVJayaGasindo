<?php

namespace App\Models;

use Database\Factories\GaleriFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Galeri extends Model
{
    /** @use HasFactory<GaleriFactory> */
    use HasFactory;

    /** Folder foto galeri di disk publik. */
    public const FOLDER_FOTO = 'galeri';

    protected $table = 'galeri';

    protected $fillable = [
        'judul',
        'keterangan',
        'foto',
        'tanggal',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Urutan yang sama untuk halaman publik dan daftar admin. */
    public function scopeUrutanTampil(Builder $query): void
    {
        $query->orderBy('urutan')->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function urlFoto(): string
    {
        return Storage::disk('public')->url($this->foto);
    }
}
