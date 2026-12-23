<?php

namespace Tests\Unit;

use App\Support\Decimal;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DecimalTest extends TestCase
{
    public function test_it_converts_decimal_strings_to_minor_units(): void
    {
        $this->assertSame(4500000, Decimal::toMinor('45000'));
        $this->assertSame(4500050, Decimal::toMinor('45000.5'));
        $this->assertSame(4500055, Decimal::toMinor('45000.55'));
        $this->assertSame(1, Decimal::toMinor('0.01'));
        $this->assertSame(0, Decimal::toMinor('0'));
        $this->assertSame(-1234, Decimal::toMinor('-12.34'));
    }

    public function test_it_rejects_float_inputs_for_money(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Decimal::toMinor(0.1);
    }

    public function test_it_formats_minor_units_back_to_decimal_strings(): void
    {
        $this->assertSame('45000.50', Decimal::formatMinor(4500050));
        $this->assertSame('0.01', Decimal::formatMinor(1));
        $this->assertSame('0.00', Decimal::formatMinor(0));
        $this->assertSame('-12.34', Decimal::formatMinor(-1234));
    }

    public function test_it_divides_minor_units_with_half_up_rounding(): void
    {
        $this->assertSame(100000, Decimal::divideMinor(1200000, 12));
        $this->assertSame(13, Decimal::divideMinor(100, 8));
        $this->assertSame(-13, Decimal::divideMinor(-100, 8));
        $this->assertSame(1, Decimal::divideMinor(12, 12));
    }

    public function test_it_calculates_whole_percentages(): void
    {
        $this->assertSame(33, Decimal::percent(1, 3));
        $this->assertSame(67, Decimal::percent(2, 3));
        $this->assertSame(100, Decimal::percent(2, 2));
        $this->assertSame(0, Decimal::percent(0, 0));
    }
}
