<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingCycle;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guests_cannot_access_subscriptions(): void
    {
        $this->get(route('subscriptions.index'))->assertRedirect(route('login'));
        $this->post(route('subscriptions.store'), [])->assertRedirect(route('login'));
    }

    public function test_user_can_create_update_and_delete_a_subscription(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Cloud storage',
            'price' => '99000.50',
            'billing_cycle' => 'monthly',
            'next_payment_on' => '2026-12-28',
            'category' => 'Productivity',
            'is_active' => '1',
        ])->assertRedirect(route('subscriptions.index'));

        $subscription = Subscription::sole();
        $this->assertSame($user->id, $subscription->user_id);
        $this->assertSame('99000.50', $subscription->price);
        $this->assertSame(BillingCycle::Monthly, $subscription->billing_cycle);
        $this->assertTrue($subscription->is_active);

        $this->actingAs($user)->put(route('subscriptions.update', $subscription), [
            'name' => 'Cloud storage pro',
            'price' => '1200000',
            'billing_cycle' => 'yearly',
            'next_payment_on' => '2027-01-15',
            'category' => '',
            'is_active' => '0',
        ])->assertRedirect(route('subscriptions.index'));

        $subscription->refresh();
        $this->assertSame('Cloud storage pro', $subscription->name);
        $this->assertSame('1200000.00', $subscription->price);
        $this->assertSame(BillingCycle::Yearly, $subscription->billing_cycle);
        $this->assertFalse($subscription->is_active);
        $this->assertNull($subscription->category);

        $this->actingAs($user)->delete(route('subscriptions.destroy', $subscription))
            ->assertRedirect(route('subscriptions.index'));

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_is_active_defaults_to_true_when_omitted_on_store(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Music',
            'price' => '54990',
            'billing_cycle' => 'monthly',
            'next_payment_on' => '2026-12-28',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Subscription::sole()->is_active);
    }

    public function test_subscription_validation_rejects_invalid_input(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => '',
            'price' => '-10',
            'billing_cycle' => 'weekly',
            'next_payment_on' => '28-12-2026',
            'category' => str_repeat('a', 81),
        ])->assertSessionHasErrors(['name', 'price', 'billing_cycle', 'next_payment_on', 'category']);

        $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Music',
            'price' => '12.345',
            'billing_cycle' => 'monthly',
            'next_payment_on' => '2026-12-28',
        ])->assertSessionHasErrors(['price']);

        $this->actingAs($user)->post(route('subscriptions.store'), [
            'name' => 'Music',
            'price' => '0',
            'billing_cycle' => 'monthly',
            'next_payment_on' => '2026-12-28',
        ])->assertSessionHasErrors(['price']);

        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_user_cannot_access_another_users_subscription(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $subscription = Subscription::create([
            'user_id' => $owner->id,
            'name' => 'Private service',
            'price' => '50000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-28',
            'is_active' => true,
        ]);

        $this->actingAs($intruder)->get(route('subscriptions.edit', $subscription))->assertForbidden();
        $this->actingAs($intruder)->put(route('subscriptions.update', $subscription), [
            'name' => 'Hacked',
            'price' => '1',
            'billing_cycle' => 'monthly',
            'next_payment_on' => '2026-12-28',
        ])->assertForbidden();
        $this->actingAs($intruder)->delete(route('subscriptions.destroy', $subscription))->assertForbidden();

        $this->assertDatabaseHas('subscriptions', ['id' => $subscription->id, 'name' => 'Private service']);
    }

    public function test_index_calculates_active_monthly_total_due_soon_and_filters(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 09:00:00'));

        $user = User::factory()->create();
        $other = User::factory()->create();

        // Active monthly: 100.000 / month.
        $monthly = Subscription::create([
            'user_id' => $user->id,
            'name' => 'Music streaming',
            'price' => '100000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-25',
            'category' => 'Entertainment',
            'is_active' => true,
        ]);

        // Active yearly: 1.200.000 / year => 100.000 / month.
        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Design tools',
            'price' => '1200000.00',
            'billing_cycle' => BillingCycle::Yearly,
            'next_payment_on' => '2027-03-01',
            'category' => 'Work',
            'is_active' => true,
        ]);

        // Inactive subscriptions are excluded from totals and due-soon.
        Subscription::create([
            'user_id' => $user->id,
            'name' => 'Old gym app',
            'price' => '500000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-23',
            'is_active' => false,
        ]);

        // Another user's subscription never affects this user.
        Subscription::create([
            'user_id' => $other->id,
            'name' => 'Secret service',
            'price' => '9000000.00',
            'billing_cycle' => BillingCycle::Monthly,
            'next_payment_on' => '2026-12-23',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('subscriptions.index'));

        $response->assertOk()
            ->assertSee('Music streaming')
            ->assertSee('Design tools')
            ->assertSee('Old gym app')
            ->assertDontSee('Secret service')
            ->assertSee('Rp 200.000')
            ->assertSee('Due soon')
            ->assertViewHas('monthlyTotal', '200000.00')
            ->assertViewHas('activeCount', 2)
            ->assertViewHas('dueSoon', fn ($dueSoon) => $dueSoon->pluck('id')->all() === [$monthly->id]);

        // Due soon badge must not appear for the inactive subscription due this week.
        $this->assertFalse($user->subscriptions()->where('name', 'Old gym app')->sole()->isDueSoon());

        $this->actingAs($user)->get(route('subscriptions.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Old gym app')
            ->assertViewHas('subscriptions', fn ($paginator) => $paginator->pluck('name')->all() === ['Old gym app']);

        $this->actingAs($user)->get(route('subscriptions.index', ['q' => 'design']))
            ->assertOk()
            ->assertSee('Design tools')
            ->assertViewHas('subscriptions', fn ($paginator) => $paginator->pluck('name')->all() === ['Design tools']);
    }

    public function test_create_form_defaults_next_payment_to_next_month_without_overflow(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-31 10:00:00'));

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('subscriptions.create'))
            ->assertOk()
            ->assertSee('value="2026-02-28"', false);
    }

    public function test_subscriptions_are_paginated(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 16; $i++) {
            Subscription::create([
                'user_id' => $user->id,
                'name' => "Service {$i}",
                'price' => '10000.00',
                'billing_cycle' => BillingCycle::Monthly,
                'next_payment_on' => '2027-01-01',
                'is_active' => true,
            ]);
        }

        $this->actingAs($user)->get(route('subscriptions.index'))
            ->assertOk()
            ->assertViewHas('subscriptions', fn ($paginator) => $paginator->total() === 16 && $paginator->count() === 15);
    }
}
