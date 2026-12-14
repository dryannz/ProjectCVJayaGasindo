<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan yang diubah admin, disimpan sebagai pasangan kunci dan nilai.
 * Kunci sama dengan kunci di config/perusahaan.php, yang menjadi nilai cadangan.
 */
class Pengaturan extends Model
{
    public const WHATSAPP = 'whatsapp';

    public const TEMPLATE_RFQ = 'template_rfq';

    private const KUNCI_CACHE = 'pengaturan';

    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['kunci', 'nilai'];

    /** Nilai tersimpan, atau nilai config bila belum pernah diisi. */
    public static function nilai(string $kunci): ?string
    {
        return self::tersimpan()[$kunci] ?? config('perusahaan.'.$kunci);
    }

    /** @param array<string, string> $isian */
    public static function simpan(array $isian): void
    {
        foreach ($isian as $kunci => $nilai) {
            self::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }

        Cache::memo()->forget(self::KUNCI_CACHE);
    }

    /** @return array<string, string> */
    private static function tersimpan(): array
    {
        try {
            return Cache::memo()->rememberForever(self::KUNCI_CACHE, fn (): array => self::query()->pluck('nilai', 'kunci')->all());
        } catch (QueryException $galat) {
            // Nomor WhatsApp tampil di footer: tabel yang belum dimigrasi tidak boleh mematikan situs publik.
            report($galat);

            return [];
        }
    }
}
