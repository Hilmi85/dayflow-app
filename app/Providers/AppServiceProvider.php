<?php

namespace App\Providers;

use App\Notifications\PushSender;
use App\Notifications\WebPushSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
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
        // Surface lazy-loading and silently discarded attribute issues outside production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // `composer run dev` should also run the scheduler so reminders:dispatch fires locally.
        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
