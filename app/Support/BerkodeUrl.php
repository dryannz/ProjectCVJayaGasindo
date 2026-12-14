<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;
use Illuminate\Support\Str;

/**
 * URL halaman internal memakai kode acak di kolom kode_url, bukan primary key atau nomor
 * dokumen. Kode diisi framework saat baris disimpan, juga ketika model event dimatikan.
 */
trait BerkodeUrl
{
    use HasUniqueStringIds;

    /** @return array<int, string> */
    public function uniqueIds(): array
    {
        return ['kode_url'];
    }

    public function getRouteKeyName(): string
    {
        return 'kode_url';
    }

    public function newUniqueId(): string
    {
        return Str::lower(Str::random(26));
    }

    protected function isValidUniqueId($value): bool
    {
        return is_string($value) && preg_match('/\A[a-z0-9]{26}\z/', $value) === 1;
    }
}
