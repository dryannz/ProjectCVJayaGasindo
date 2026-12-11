<?php

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as PeriodeValidator;

/**
 * Periode laporan dashboard dalam zona waktu bisnis (WIB).
 *
 * Kolom DATE dibandingkan dengan tanggal WIB apa adanya. Kolom TIMESTAMP disimpan
 * dalam zona app.timezone, sehingga batas periodenya dikonversi lebih dulu.
 * Semua rentang memakai batas akhir eksklusif (hari setelah tanggal selesai).
 */
final class DashboardPeriod
{
    public const BULAN_INI = 'bulan_ini';

    public const BULAN_LALU = 'bulan_lalu';

    public const TIGA_PULUH_HARI = '30_hari';

    public const TAHUN_INI = 'tahun_ini';

    public const MANUAL = 'manual';

    public const PILIHAN = [
        self::BULAN_INI => 'Bulan ini',
        self::BULAN_LALU => 'Bulan lalu',
        self::TIGA_PULUH_HARI => '30 hari terakhir',
        self::TAHUN_INI => 'Tahun ini',
        self::MANUAL => 'Rentang tanggal manual',
    ];

    public const MAKS_HARI = 366;

    private function __construct(
        public readonly string $pilihan,
        public readonly CarbonImmutable $mulai,
        public readonly CarbonImmutable $selesai,
    ) {}

    public static function zonaWaktu(): string
    {
        return (string) config('perusahaan.zona_waktu', 'Asia/Jakarta');
    }

    public static function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zonaWaktu())->startOfDay();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function validator(array $input): PeriodeValidator
    {
        return Validator::make($input, [
            'periode' => ['nullable', 'string', Rule::in(array_keys(self::PILIHAN))],
            'dari' => ['exclude_unless:periode,'.self::MANUAL, 'required', 'date_format:Y-m-d'],
            'sampai' => ['exclude_unless:periode,'.self::MANUAL, 'required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ], [
            'periode.in' => 'Pilihan periode tidak dikenal.',
            'dari.required' => 'Tanggal awal wajib diisi untuk rentang manual.',
            'dari.date_format' => 'Tanggal awal tidak valid.',
            'sampai.required' => 'Tanggal akhir wajib diisi untuk rentang manual.',
            'sampai.date_format' => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ])->after(function (PeriodeValidator $validator): void {
            $data = $validator->getData();

            if ($validator->errors()->isNotEmpty() || ($data['periode'] ?? null) !== self::MANUAL) {
                return;
            }

            $jumlahHari = self::tanggal($data['dari'])->diffInDays(self::tanggal($data['sampai'])) + 1;

            if ($jumlahHari > self::MAKS_HARI) {
                $validator->errors()->add('sampai', 'Rentang tanggal maksimal '.self::MAKS_HARI.' hari.');
            }
        });
    }

    /**
     * @param  array{periode?: string|null, dari?: string, sampai?: string}  $validated
     */
    public static function fromValidated(array $validated, ?CarbonImmutable $hariIni = null): self
    {
        $pilihan = $validated['periode'] ?? self::BULAN_INI;

        if ($pilihan === self::MANUAL) {
            return new self(self::MANUAL, self::tanggal($validated['dari']), self::tanggal($validated['sampai']));
        }

        return self::preset($pilihan, $hariIni);
    }

    public static function preset(string $pilihan, ?CarbonImmutable $hariIni = null): self
    {
        $hariIni = ($hariIni ?? self::hariIni())->startOfDay();

        return match ($pilihan) {
            self::BULAN_LALU => new self(
                $pilihan,
                $hariIni->subMonthNoOverflow()->startOfMonth(),
                $hariIni->subMonthNoOverflow()->endOfMonth()->startOfDay(),
            ),
            self::TIGA_PULUH_HARI => new self($pilihan, $hariIni->subDays(29), $hariIni),
            self::TAHUN_INI => new self($pilihan, $hariIni->startOfYear(), $hariIni->endOfYear()->startOfDay()),
            default => new self(self::BULAN_INI, $hariIni->startOfMonth(), $hariIni->endOfMonth()->startOfDay()),
        };
    }

    public function tanggalMulai(): string
    {
        return $this->mulai->toDateString();
    }

    public function tanggalSelesai(): string
    {
        return $this->selesai->toDateString();
    }

    public function jumlahHari(): int
    {
        return (int) $this->mulai->diffInDays($this->selesai) + 1;
    }

    /**
     * Batasi kolom DATE ke periode ini. Perbandingan string setengah terbuka
     * juga benar untuk nilai "Y-m-d 00:00:00" yang disimpan SQLite.
     */
    public function filterTanggal(Builder $query, string $kolom): void
    {
        $query->where($kolom, '>=', $this->tanggalMulai())
            ->where($kolom, '<', $this->selesai->addDay()->toDateString());
    }

    /**
     * Batasi kolom TIMESTAMP ke periode ini, dengan batas WIB yang dikonversi ke zona penyimpanan.
     */
    public function filterWaktu(Builder $query, string $kolom): void
    {
        [$mulai, $akhir] = self::batasWaktu($this->mulai, $this->selesai->addDay());

        $query->where($kolom, '>=', $mulai)->where($kolom, '<', $akhir);
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function batasWaktu(CarbonImmutable $mulai, CarbonImmutable $akhirEksklusif): array
    {
        $zonaPenyimpanan = (string) config('app.timezone', 'UTC');

        return [
            $mulai->setTimezone($zonaPenyimpanan)->format('Y-m-d H:i:s'),
            $akhirEksklusif->setTimezone($zonaPenyimpanan)->format('Y-m-d H:i:s'),
        ];
    }

    public function label(): string
    {
        $format = 'j F Y';

        if ($this->mulai->isSameDay($this->selesai)) {
            return $this->mulai->locale('id')->translatedFormat($format);
        }

        return $this->mulai->locale('id')->translatedFormat($format).' – '.$this->selesai->locale('id')->translatedFormat($format);
    }

    /**
     * @return array{periode: string, dari?: string, sampai?: string}
     */
    public function queryParameters(): array
    {
        if ($this->pilihan !== self::MANUAL) {
            return ['periode' => $this->pilihan];
        }

        return ['periode' => self::MANUAL, 'dari' => $this->tanggalMulai(), 'sampai' => $this->tanggalSelesai()];
    }

    private static function tanggal(string $tanggal): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $tanggal, self::zonaWaktu());
    }
}
