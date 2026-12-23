<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'name', 'price', 'billing_cycle', 'next_payment_on', 'category', 'is_active'])]
class Subscription extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'billing_cycle' => BillingCycle::class,
            'next_payment_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Monthly cost equivalent as a decimal string (yearly prices are divided by 12).
     */
    public function monthlyEquivalent(): string
    {
        $minor = $this->billing_cycle->monthlyMinor(Decimal::toMinor($this->price));

        return Decimal::formatMinor($minor);
    }

    public function isDueSoon(int $withinDays = 7): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = Carbon::now()->startOfDay();

        return $this->next_payment_on->betweenIncluded($today, $today->copy()->addDays($withinDays));
    }
}
