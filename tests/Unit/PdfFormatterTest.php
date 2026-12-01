<?php

namespace Tests\Unit;

use App\Services\Pdf\PdfFormatter;
use PHPUnit\Framework\TestCase;

class PdfFormatterTest extends TestCase
{
    public function test_money_formats_indonesian_currency_without_rounding_to_decimals(): void
    {
        $this->assertSame('Rp 1.234.568', PdfFormatter::money(1234567.8));
        $this->assertSame('1.234.568', PdfFormatter::money(1234567.8, false));
    }

    public function test_date_uses_indonesian_month_names_and_dash_for_missing_values(): void
    {
        $this->assertSame('2 Desember 2026', PdfFormatter::date('2026-12-02'));
        $this->assertSame('-', PdfFormatter::date(null));
    }

    public function test_terbilang_is_uppercase_and_wrapped_for_document_copy(): void
    {
        $this->assertSame('#SATU JUTA DUA RIBU RUPIAH#', PdfFormatter::terbilang(1002000));
    }

    public function test_lines_and_values_ignore_config_placeholders(): void
    {
        $this->assertSame(['Syarat satu', 'Syarat dua'], PdfFormatter::lines("Syarat satu\n[ISI: Syarat tiga]\nSyarat dua"));
        $this->assertSame('-', PdfFormatter::value('[ISI: Nama perusahaan]'));
        $this->assertSame('Terisi', PdfFormatter::value('Terisi'));
    }

    public function test_safe_filename_removes_path_separators_and_unsafe_characters(): void
    {
        $this->assertSame('Invoice-INV-2026-11-0001.pdf', PdfFormatter::safeFilename('Invoice', 'INV/2026/11/0001'));
    }
}
