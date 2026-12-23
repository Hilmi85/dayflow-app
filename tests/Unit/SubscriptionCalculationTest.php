<?php

namespace Tests\Unit;

use App\Enums\BillingCycle;
use App\Models\Subscription;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionCalculationTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_monthly_equivalent_returns_decimal_string(): void
    {
        $monthly = new Subscription(['price' => '54990.00', 'billing_cycle' => BillingCycle::Monthly]);
        $yearly = new Subscription(['price' => '1200000.00', 'billing_cycle' => BillingCycle::Yearly]);

        $this->assertSame('54990.00', $monthly->monthlyEquivalent());
        $this->assertSame('100000.00', $yearly->monthlyEquivalent());
    }

    public function test_yearly_equivalent_rounds_half_up_to_two_decimals(): void
    {
        // 1000.00 / 12 = 83.333... => 83.33
        $subscription = new Subscription(['price' => '1000.00', 'billing_cycle' => BillingCycle::Yearly]);

        $this->assertSame('83.33', $subscription->monthlyEquivalent());
    }

    public function test_is_due_soon_only_for_active_subscriptions_within_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $make = fn (string $date, bool $active = true) => new Subscription([
            'price' => '10000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => $date,
            'is_active' => $active,
        ]);

        $this->assertTrue($make('2026-12-22')->isDueSoon());   // today counts
        $this->assertTrue($make('2026-12-29')->isDueSoon());   // exactly 7 days ahead
        $this->assertFalse($make('2026-12-30')->isDueSoon());  // 8 days ahead
        $this->assertFalse($make('2026-12-21')->isDueSoon());  // already past
        $this->assertFalse($make('2026-12-23', false)->isDueSoon());
        $this->assertTrue($make('2026-12-25')->isDueSoon(5));
        $this->assertFalse($make('2026-12-25')->isDueSoon(2));
    }
}
