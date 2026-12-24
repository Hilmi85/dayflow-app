<?php

use App\Http\Controllers\Admin\UserPasswordResetController;
use App\Http\Controllers\Auth\TemporaryPasswordChangeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\BudgetController;
use App\Http\Controllers\Finance\FinanceCategoryController;
use App\Http\Controllers\Finance\TransactionController;
use App\Http\Controllers\Knowledge\NoteCategoryController;
use App\Http\Controllers\Knowledge\NoteController;
use App\Http\Controllers\Knowledge\TagController;
use App\Http\Controllers\Notifications\DispatchRemindersController;
use App\Http\Controllers\Notifications\NotificationPreferenceController;
use App\Http\Controllers\Notifications\PushSubscriptionController;
use App\Http\Controllers\Notifications\ReminderController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\TaskController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Subscriptions\SubscriptionController;
use App\Http\Middleware\RequirePasswordChange;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Called by Vercel Schedules with "Authorization: Bearer <CRON_SECRET>"; CSRF is excluded in bootstrap/app.php.
Route::post('cron/reminders', DispatchRemindersController::class)->name('cron.reminders');

Route::middleware('auth')->group(function () {
    Route::get('/password/temporary', [TemporaryPasswordChangeController::class, 'edit'])
        ->name('password.temporary.edit');
    Route::put('/password/temporary', [TemporaryPasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.temporary.update');
});

Route::middleware(['auth', RequirePasswordChange::class])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('can:manage-user-password-resets')->group(function () {
        Route::get('/password-resets', [UserPasswordResetController::class, 'create'])
            ->name('password-resets.create');
        Route::post('/password-resets', [UserPasswordResetController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('password-resets.store');
    });
});

Route::middleware(['auth', 'verified', RequirePasswordChange::class])->group(function () {
    Route::post('/onboarding/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Finance
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::resource('transactions', TransactionController::class)->except(['show']);
        Route::resource('categories', FinanceCategoryController::class)->except(['show']);
        Route::resource('budgets', BudgetController::class)->except(['show']);
    });

    // Knowledge
    Route::prefix('knowledge')->name('knowledge.')->group(function () {
        Route::patch('notes/{note}/pin', [NoteController::class, 'togglePin'])->name('notes.pin');
        Route::resource('notes', NoteController::class);
        Route::resource('categories', NoteCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::delete('tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
    });

    // Projects and tasks
    Route::post('projects/{project}/tasks', [TaskController::class, 'store'])->name('projects.tasks.store');
    Route::patch('projects/tasks/{task}', [TaskController::class, 'update'])->name('projects.tasks.update');
    Route::delete('projects/tasks/{task}', [TaskController::class, 'destroy'])->name('projects.tasks.destroy');
    Route::resource('projects', ProjectController::class);

    // Subscriptions
    Route::resource('subscriptions', SubscriptionController::class)->except(['show']);

    // Reminders, notification preferences, and Web Push device subscriptions
    Route::get('notifications/reminders', [ReminderController::class, 'index'])->name('notifications.reminders');
    Route::post('notifications/reminders/read', [ReminderController::class, 'markRead'])->name('notifications.reminders.read');
    Route::post('notifications/reminders/read-all', [ReminderController::class, 'markAllRead'])->name('notifications.reminders.read-all');
    Route::post('notifications/reminders/dismiss', [ReminderController::class, 'dismiss'])->name('notifications.reminders.dismiss');
    Route::post('notifications/test', [ReminderController::class, 'test'])
        ->middleware('can:manage-user-password-resets')
        ->name('notifications.test');
    Route::patch('notifications/preferences', [NotificationPreferenceController::class, 'update'])->name('notifications.preferences.update');
    Route::post('push/subscriptions', [PushSubscriptionController::class, 'store'])->name('push.subscriptions.store');
    Route::delete('push/subscriptions/{pushSubscription}', [PushSubscriptionController::class, 'destroy'])->name('push.subscriptions.destroy');
});

Route::middleware(['auth', RequirePasswordChange::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings/language', [SettingsController::class, 'updateLanguage'])->name('settings.language.update');
});

require __DIR__.'/auth.php';
