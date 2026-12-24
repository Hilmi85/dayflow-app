<?php

namespace App\Providers;

use App\Models\User;
use App\Notifications\PushSender;
use App\Notifications\WebPushSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PushSender::class, WebPushSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-user-password-resets', fn (User $user): bool => in_array(
            (int) $user->getKey(),
            config('dayflow.password_reset_admin_ids', []),
            true,
        ));

        // Surface lazy-loading and silently discarded attribute issues outside production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // `composer run dev` should also run the scheduler so reminders:dispatch fires locally.
        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
