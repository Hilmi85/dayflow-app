<?php

namespace Tests\Unit;

use App\Support\Idr;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class IdrTest extends TestCase
{
    public function test_it_formats_decimal_amounts_as_rupiah(): void
    {
        $this->assertSame('Rp 0', Idr::format('0.00'));
        $this->assertSame('Rp 45.000', Idr::format('45000.00'));
        $this->assertSame('Rp 1.250.000', Idr::format('1250000.00'));
        $this->assertSame('Rp 99.500', Idr::format('99500.49'));
    }

    public function test_it_rejects_float_inputs_for_money(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Idr::format(0.1);
    }
}
