<?php

namespace App\Reminders;

use App\Enums\PushOutcome;
use App\Models\ReminderState;
use App\Models\User;
use App\Notifications\PushSender;
use Illuminate\Support\Carbon;

/**
 * Delivers each due reminder to the user's subscribed devices at most once,
 * tracking delivery and persisted read/dismissed state in reminder_states.
 */
class ReminderDispatcher
{
    public function __construct(
        private readonly ReminderService $reminders,
        private readonly PushSender $sender,
    ) {}

    /**
     * @return array{sent: int, failed: int, expired: int, pruned: int, pending: int}
     */
    public function dispatch(User $user, ?Carbon $now = null): array
    {
        $stamp = ($now ?? Carbon::now())->copy()->timezone('Asia/Jakarta');
        $result = ['sent' => 0, 'failed' => 0, 'expired' => 0, 'pruned' => 0, 'pending' => 0];

        $reminders = $this->reminders->forUser($user, $stamp);
        $keys = array_map(fn (Reminder $reminder) => $reminder->key, $reminders);

        // Reminders that no longer apply (completed, removed, new month) no longer need state rows.
        $states = ReminderState::query()->where('user_id', $user->id);
        $result['pruned'] = $keys === []
            ? $states->delete()
            : $states->whereNotIn('reminder_key', $keys)->delete();

        if ($reminders === []) {
            return $result;
        }

        $subscriptions = $user->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return $result;
        }

        $statesByKey = $user->reminderStates()
            ->whereIn('reminder_key', $keys)
            ->get()
            ->keyBy('reminder_key');

        $limit = max(1, (int) config('reminders.max_pushes_per_run', 5));
        $attempted = 0;

        foreach ($reminders as $reminder) {
            $state = $statesByKey->get($reminder->key);

            if ($state?->pushed_at !== null || $state?->dismissed_at !== null) {
                continue;
            }

            if ($attempted >= $limit) {
                break;
            }

            $attempted++;
            $result['pending']++;
            $delivered = false;

            foreach ($subscriptions as $subscription) {
                $outcome = $this->sender->send($subscription, $reminder->toPushPayload());

                if ($outcome === PushOutcome::Sent) {
                    $delivered = true;
                    $result['sent']++;
                    $subscription->forceFill(['last_used_at' => $stamp])->save();
                } elseif ($outcome === PushOutcome::Expired) {
                    $result['expired']++;
                    $subscription->delete();
                    $subscriptions = $subscriptions->reject(
                        fn ($candidate) => $candidate->is($subscription)
                    )->values();
                } else {
                    $result['failed']++;
                }
            }

            if ($delivered) {
                $result['pending']--;

                ReminderState::query()->updateOrCreate(
                    ['user_id' => $user->id, 'reminder_key' => $reminder->key],
                    ['pushed_at' => $stamp],
                );
            }

            if ($subscriptions->isEmpty()) {
                break;
            }
        }

        return $result;
    }
}
