<?php

namespace App\Console\Commands;

use App\Models\ReminderState;
use App\Models\User;
use App\Notifications\PushSender;
use App\Reminders\ReminderDispatcher;
use App\Reminders\ReminderService;
use Illuminate\Console\Command;

class DispatchRemindersCommand extends Command
{
    protected $signature = 'reminders:dispatch
        {--user= : Only dispatch reminders for this user ID}
        {--dry-run : Show which reminders would be pushed without sending anything}';

    protected $description = 'Send due Dayflow reminders to subscribed phone and browser devices';

    public function handle(ReminderService $reminders, ReminderDispatcher $dispatcher, PushSender $sender): int
    {
        $userId = $this->option('user');
        $dryRun = (bool) $this->option('dry-run');

        if ($userId !== null && ! User::query()->whereKey((int) $userId)->exists()) {
            $this->error("User #{$userId} was not found.");

            return self::FAILURE;
        }

        if (! $dryRun && ! $sender->isConfigured()) {
            $this->error('Web Push is not configured. Run `php artisan webpush:keys` and set WEBPUSH_VAPID_PUBLIC_KEY and WEBPUSH_VAPID_PRIVATE_KEY.');

            return self::FAILURE;
        }

        $users = User::query()
            ->when($userId !== null, fn ($query) => $query->whereKey((int) $userId))
            ->orderBy('id')
            ->cursor();

        $totals = ['sent' => 0, 'failed' => 0, 'expired' => 0, 'pruned' => 0];

        foreach ($users as $user) {
            if ($dryRun) {
                $this->reportDryRun($user, $reminders);

                continue;
            }

            $result = $dispatcher->dispatch($user);

            foreach (['sent', 'failed', 'expired', 'pruned'] as $key) {
                $totals[$key] += $result[$key];
            }

            if ($result['sent'] > 0 || $result['expired'] > 0) {
                $this->line("User #{$user->id}: {$result['sent']} sent, {$result['failed']} failed, {$result['expired']} expired subscription(s) removed.");
            }
        }

        if ($dryRun) {
            $this->info('Dry run complete. Nothing was sent.');

            return self::SUCCESS;
        }

        $this->info("Reminder dispatch complete: {$totals['sent']} sent, {$totals['failed']} failed, {$totals['expired']} expired subscription(s) removed, {$totals['pruned']} stale state row(s) pruned.");

        return self::SUCCESS;
    }

    private function reportDryRun(User $user, ReminderService $reminders): void
    {
        if ($user->pushSubscriptions()->doesntExist()) {
            return;
        }

        $all = $reminders->forUser($user);
        $keys = array_map(fn ($reminder) => $reminder->key, $all);
        $states = $keys === []
            ? collect()
            : ReminderState::query()
                ->where('user_id', $user->id)
                ->whereIn('reminder_key', $keys)
                ->get()
                ->keyBy('reminder_key');

        $pending = array_values(array_filter($all, function ($reminder) use ($states): bool {
            $state = $states->get($reminder->key);

            return $state?->pushed_at === null && $state?->dismissed_at === null;
        }));

        $this->line("User #{$user->id}: ".count($pending).' reminder(s) pending');

        foreach ($pending as $reminder) {
            $this->line("  - [{$reminder->group}] {$reminder->title} — {$reminder->message}");
        }
    }
}
