<?php

namespace Tests\Feature;

use App\Services\Dashboard\DashboardPeriod;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardPeriodTest extends TestCase
{
    public function test_today_follows_jakarta_time_instead_of_the_utc_application_clock(): void
    {
        // 31 Maret 18:00 UTC sudah 1 April 01:00 WIB.
        $this->travelTo(CarbonImmutable::parse('2026-03-31 18:00:00', 'UTC'));

        $periode = DashboardPeriod::preset(DashboardPeriod::BULAN_INI);

        $this->assertSame('2026-04-01', $periode->tanggalMulai());
        $this->assertSame('2026-04-30', $periode->tanggalSelesai());
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function presetRanges(): array
    {
        return [
            'bulan ini' => [DashboardPeriod::BULAN_INI, '2026-03-01', '2026-03-31'],
            'bulan lalu tanpa melompat ke Maret' => [DashboardPeriod::BULAN_LALU, '2026-02-01', '2026-02-28'],
            '30 hari terakhir termasuk hari ini' => [DashboardPeriod::TIGA_PULUH_HARI, '2026-03-02', '2026-03-31'],
            'tahun ini' => [DashboardPeriod::TAHUN_INI, '2026-01-01', '2026-12-31'],
        ];
    }

    #[DataProvider('presetRanges')]
    public function test_presets_resolve_to_whole_days(string $pilihan, string $mulai, string $selesai): void
    {
        $periode = DashboardPeriod::preset($pilihan, CarbonImmutable::parse('2026-03-31', 'Asia/Jakarta'));

        $this->assertSame($pilihan, $periode->pilihan);
        $this->assertSame($mulai, $periode->tanggalMulai());
        $this->assertSame($selesai, $periode->tanggalSelesai());
    }

    public function test_missing_period_defaults_to_this_month(): void
    {
        $validator = DashboardPeriod::validator([]);

        $this->assertTrue($validator->passes());
        $periode = DashboardPeriod::fromValidated($validator->validated(), CarbonImmutable::parse('2026-12-11', 'Asia/Jakarta'));

        $this->assertSame(DashboardPeriod::BULAN_INI, $periode->pilihan);
        $this->assertSame('2026-12-01', $periode->tanggalMulai());
    }

    public function test_manual_range_of_exactly_366_days_is_accepted(): void
    {
        $validator = DashboardPeriod::validator(['periode' => 'manual', 'dari' => '2027-01-01', 'sampai' => '2028-01-01']);

        $this->assertTrue($validator->passes());
        $periode = DashboardPeriod::fromValidated($validator->validated());

        $this->assertSame(366, $periode->jumlahHari());
        $this->assertSame(['periode' => 'manual', 'dari' => '2027-01-01', 'sampai' => '2028-01-01'], $periode->queryParameters());
    }

    public function test_manual_range_may_be_a_single_day(): void
    {
        $validator = DashboardPeriod::validator(['periode' => 'manual', 'dari' => '2026-12-11', 'sampai' => '2026-12-11']);

        $this->assertTrue($validator->passes());
        $this->assertSame(1, DashboardPeriod::fromValidated($validator->validated())->jumlahHari());
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string, 2: string}>
     */
    public static function invalidInputs(): array
    {
        return [
            'tanggal akhir sebelum tanggal awal' => [['periode' => 'manual', 'dari' => '2026-12-10', 'sampai' => '2026-12-01'], 'sampai', 'Tanggal akhir tidak boleh sebelum tanggal awal.'],
            'lebih dari 366 hari' => [['periode' => 'manual', 'dari' => '2027-01-01', 'sampai' => '2028-01-02'], 'sampai', 'Rentang tanggal maksimal 366 hari.'],
            'tanggal awal kosong' => [['periode' => 'manual', 'sampai' => '2026-12-01'], 'dari', 'Tanggal awal wajib diisi untuk rentang manual.'],
            'format tanggal salah' => [['periode' => 'manual', 'dari' => '12/01/2026', 'sampai' => '2026-12-31'], 'dari', 'Tanggal awal tidak valid.'],
            'pilihan tidak dikenal' => [['periode' => 'minggu_ini'], 'periode', 'Pilihan periode tidak dikenal.'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidInputs')]
    public function test_invalid_period_input_is_rejected_with_an_indonesian_message(array $input, string $field, string $message): void
    {
        $validator = DashboardPeriod::validator($input);

        $this->assertTrue($validator->fails());
        $this->assertSame($message, $validator->errors()->first($field));
    }

    public function test_manual_dates_are_ignored_for_preset_periods(): void
    {
        $validator = DashboardPeriod::validator(['periode' => 'tahun_ini', 'dari' => 'bukan-tanggal']);

        $this->assertTrue($validator->passes());
        $this->assertSame(['periode' => 'tahun_ini'], $validator->validated());
    }
}
