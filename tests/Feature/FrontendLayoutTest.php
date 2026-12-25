<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FrontendLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_include_theme_initialisation_and_accessible_toggle(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('dayflow-theme', false)
            ->assertSee('Toggle color theme')
            ->assertSee('for="email"', false)
            ->assertSee('name="email"', false)
            ->assertSee('class="checkbox"', false)
            ->assertSee('aria-hidden="true"', false);
    }

    public function test_shared_layout_provides_navigation_landmarks_and_theme_toggle(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Skip to content')
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-label="Open navigation"', false)
            ->assertSee('aria-label="Toggle color theme"', false)
            ->assertSee('aria-label="Account menu"', false);
    }

    public function test_mobile_theme_toggle_is_grouped_inside_the_profile_dropdown(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('hidden sm:inline-flex', false)
            ->assertSee('sm:hidden', false)
            ->assertSee('w-64', false)
            ->assertSee('href="'.route('profile.edit').'"', false)
            ->assertSee('href="'.route('settings.edit').'"', false)
            ->assertSee("x-text=\"dark ? 'Switch to light mode' : 'Switch to dark mode'\"", false)
            ->assertSee('aria-label="Account menu"', false);
    }

    public function test_welcome_page_renders_colorful_theme_aware_module_cards(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('dayflow-theme', false)
            ->assertSee('theme-switch', false)
            ->assertSee('df-rise', false)
            ->assertSee('df-stagger', false)
            ->assertSee('bg-info-soft', false)
            ->assertSee('bg-violet-soft', false)
            ->assertSee('tap-link', false);
    }

    public function test_ui_shell_keeps_theme_toggle_hooks_and_adds_theme_aware_motion_classes(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('auth-brand-panel', false)
            ->assertSee('df-rise', false)
            ->assertSee('theme-switch', false)
            ->assertSee('dark:-rotate-90', false)
            ->assertSee('btn-primary', false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('app-sidebar', false)
            ->assertSee('app-sidebar fixed inset-y-0 left-0 z-50', false)
            ->assertSee('app-topbar', false)
            ->assertSee('app-topbar sticky top-0 z-40', false)
            ->assertSee('app-main', false)
            ->assertSee('nav-item-active', false)
            ->assertSee('dashboard-hero', false)
            ->assertSee('finance-stat-card', false)
            ->assertSee('finance-stat-card--balance', false)
            ->assertSee('finance-stat-card--income', false)
            ->assertSee('finance-stat-card--expense', false)
            ->assertSee('status-card', false)
            ->assertSee('status-card--accent', false)
            ->assertSee('status-card--neutral', false)
            ->assertSee('status-card--warning', false)
            ->assertSee('status-card--danger', false)
            ->assertSee('status-card--success', false)
            ->assertSee('status-card-icon', false)
            ->assertSee('df-stagger', false)
            ->assertSee('mobile-nav-item', false);
    }

    public function test_authenticated_pages_share_consistent_headers_and_mobile_motion_hooks(): void
    {
        $user = User::factory()->create();

        foreach (['/projects', '/finance/transactions', '/settings', '/profile'] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('page-header df-rise', false)
                ->assertSee('page-header-accent', false)
                ->assertSee('mobile-nav-item', false);
        }

        $this->actingAs($user)
            ->get('/projects')
            ->assertOk()
            ->assertSee('tap-link', false);
    }

    public function test_authenticated_pages_show_the_same_jakarta_date_and_clock_in_the_navbar(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 19:20:57', 'Asia/Jakarta'));

        try {
            $user = User::factory()->create();
            $this->actingAs($user)
                ->get('/dashboard')
                ->assertOk()
                ->assertSee('Tuesday, 22 December 2026')
                ->assertSee('19:20:57 WIB')
                ->assertSee('aria-label="Current time in Jakarta"', false);

            $this->get(route('finance.transactions.index'))
                ->assertOk()
                ->assertSee('Tuesday, 22 December 2026')
                ->assertSee('19:20:57 WIB')
                ->assertSee('aria-label="Current time in Jakarta"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_session_status_is_rendered_as_a_dismissible_toast(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['status' => 'Transaction saved.'])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('Transaction saved.')
            ->assertSee('aria-label="Dismiss message"', false);
    }

    public function test_dashboard_chart_has_a_text_table_equivalent(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-chart="finance-months"', false)
            ->assertSee('View as table')
            ->assertSee('Cash flow')
            ->assertSee('aria-label="Bar chart', false)
            ->assertViewHas('cashflowSeries', fn ($series) => count($series) === 6);
    }

    public function test_dashboard_chart_series_uses_only_owner_transactions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Transaction::create([
            'user_id' => $user->id,
            'type' => TransactionType::Income,
            'amount' => '2500000.00',
            'occurred_on' => now()->toDateString(),
        ]);

        Transaction::create([
            'user_id' => $other->id,
            'type' => TransactionType::Expense,
            'amount' => '9900000.00',
            'occurred_on' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Rp 2.500.000')
            ->assertDontSee('Rp 9.900.000');
    }

    public function test_forms_expose_loading_state_hooks_and_delete_confirmation(): void
    {
        $user = User::factory()->create();
        $category = FinanceCategory::create([
            'user_id' => $user->id,
            'name' => 'Food',
            'type' => TransactionType::Expense,
        ]);
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'finance_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => '45000.00',
            'occurred_on' => '2026-12-22',
            'description' => 'Lunch',
        ]);

        $this->actingAs($user)
            ->get(route('finance.transactions.create'))
            ->assertOk()
            ->assertSee('x-data="submitForm()"', false)
            ->assertSee('x-on:submit="submit($event)"', false)
            ->assertSee('typeof submitting', false);

        $this->actingAs($user)
            ->get(route('finance.transactions.index'))
            ->assertOk()
            ->assertSee("submitForm('Delete this transaction?')", false)
            ->assertSee('aria-label="Delete transaction Lunch"', false)
            ->assertSee('aria-label="Edit transaction Lunch"', false);
    }

    public function test_validation_errors_render_an_accessible_summary(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->from(route('finance.transactions.create'))
            ->post(route('finance.transactions.store'), [
                'type' => 'expense',
                'amount' => '-100',
                'occurred_on' => 'not-a-date',
            ])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Please fix the following:')
            ->assertSee('id="amount"', false);
    }
}
