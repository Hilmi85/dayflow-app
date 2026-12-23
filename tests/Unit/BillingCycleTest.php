<?php

namespace Tests\Unit;

use App\Enums\BillingCycle;
use PHPUnit\Framework\TestCase;

class BillingCycleTest extends TestCase
{
    public function test_monthly_prices_are_returned_unchanged_in_minor_units(): void
    {
        $this->assertSame(5499000, BillingCycle::Monthly->monthlyMinor(5499000));
    }

    public function test_yearly_prices_are_converted_to_a_monthly_equivalent(): void
    {
        $this->assertSame(1000000, BillingCycle::Yearly->monthlyMinor(12000000));
        $this->assertSame(83, BillingCycle::Yearly->monthlyMinor(1000));
    }
}
