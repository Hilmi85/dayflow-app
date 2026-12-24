<?php

namespace App\Http\Controllers\Subscriptions;

use App\Enums\BillingCycle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\StoreSubscriptionRequest;
use App\Http\Requests\Subscriptions\UpdateSubscriptionRequest;
use App\Models\Subscription;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Subscription::class);

        $user = $request->user();

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $subscriptions = $user->subscriptions()
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(
                fn (Builder $inner) => $inner->where('name', 'like', '%'.$term.'%')
                    ->orWhere('category', 'like', '%'.$term.'%')
            ))
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('next_payment_on')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $activeSubscriptions = $user->subscriptions()->where('is_active', true)->orderBy('next_payment_on')->get();

        $monthlyMinor = $activeSubscriptions->sum(
            fn (Subscription $subscription) => $subscription->billing_cycle->monthlyMinor(Decimal::toMinor($subscription->price))
        );

        return view('subscriptions.index', [
            'subscriptions' => $subscriptions,
            'filters' => $filters,
            'monthlyTotal' => Decimal::formatMinor((int) $monthlyMinor),
            'activeCount' => $activeSubscriptions->count(),
            'dueSoon' => $activeSubscriptions->filter->isDueSoon(7)->values(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Subscription::class);

        return view('subscriptions.create', [
            'subscription' => new Subscription([
                'billing_cycle' => BillingCycle::Monthly,
                'is_active' => true,
                'next_payment_on' => now()->addMonthNoOverflow()->toDateString(),
            ]),
            'cycles' => BillingCycle::cases(),
        ]);
    }

    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $this->authorize('create', Subscription::class);

        $validated = $request->validated();
        $validated['is_active'] = $validated['is_active'] ?? true;

        $request->user()->subscriptions()->create($validated);

        return redirect()->route('subscriptions.index')->with('status', __('Subscription saved.'));
    }

    public function edit(Subscription $subscription): View
    {
        $this->authorize('update', $subscription);

        return view('subscriptions.edit', [
            'subscription' => $subscription,
            'cycles' => BillingCycle::cases(),
        ]);
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->authorize('update', $subscription);

        $subscription->update($request->validated());

        return redirect()->route('subscriptions.index')->with('status', __('Subscription updated.'));
    }

    public function destroy(Subscription $subscription): RedirectResponse
    {
        $this->authorize('delete', $subscription);

        $subscription->delete();

        return redirect()->route('subscriptions.index')->with('status', __('Subscription deleted.'));
    }
}
