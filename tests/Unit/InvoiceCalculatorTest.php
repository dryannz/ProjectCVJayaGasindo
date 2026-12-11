<?php

namespace Tests\Unit;

use App\Support\InvoiceCalculator;
use PHPUnit\Framework\TestCase;

class InvoiceCalculatorTest extends TestCase
{
    public function test_it_calculates_discount_tax_and_withholding_tax_as_integer_rupiah(): void
    {
        $result = InvoiceCalculator::calculate([
            'subtotal' => 39_000_000,
            'diskon_persen' => 5,
            'kena_ppn' => true,
            'ppn_persen' => 11,
            'kena_pph' => true,
            'pph_persen' => 2,
        ]);

        $this->assertSame(39_000_000, $result['subtotal']);
        $this->assertSame(1_950_000, $result['discount']);
        $this->assertSame(37_050_000, $result['base']);
        $this->assertSame(4_075_500, $result['ppn']);
        $this->assertSame(741_000, $result['pph']);
        $this->assertSame(40_384_500, $result['total']);
    }

    public function test_it_rounds_percentage_results_to_whole_rupiah(): void
    {
        $result = InvoiceCalculator::calculate([
            'subtotal' => 100,
            'kena_ppn' => true,
            'ppn_persen' => 11,
        ]);

        $this->assertSame(11, $result['ppn']);
        $this->assertSame(111, $result['total']);
    }

    public function test_withholding_tax_applies_only_to_the_service_share_after_discount(): void
    {
        $result = InvoiceCalculator::calculate([
            'subtotal' => 1_000_000,
            'subtotal_jasa' => 400_000,
            'diskon_persen' => 10,
            'kena_ppn' => true,
            'ppn_persen' => 11,
            'kena_pph' => true,
            'pph_persen' => 2,
        ]);

        $this->assertSame(99_000, $result['ppn']);
        $this->assertSame(7_200, $result['pph']);
        $this->assertSame(991_800, $result['total']);
    }
}
