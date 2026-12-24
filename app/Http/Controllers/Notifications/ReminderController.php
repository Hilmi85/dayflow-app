<?php

namespace App\Http\Controllers\Notifications;

use App\Enums\PushOutcome;
use App\Http\Controllers\Controller;
use App\Models\ReminderState;
use App\Models\User;
use App\Notifications\PushSender;
use App\Reminders\Reminder;
use App\Reminders\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    /**
     * Current reminders and unread count for the signed-in user.
     */
    public function index(Request $request, ReminderService $reminders): JsonResponse
    {
        return response()->json($this->summary($request->user(), $reminders));
    }

    /**
     * Mark one active reminder as read.
     */
    public function markRead(Request $request, ReminderService $reminders): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:191'],
        ]);

        $user = $request->user();
        $this->ensureCurrentKey($user, $reminders, $data['key']);

        $state = ReminderState::query()->firstOrNew([
            'user_id' => $user->id,
            'reminder_key' => $data['key'],
        ]);

        if ($state->read_at === null) {
            $state->read_at = now();
            $state->save();
        }

        return response()->json($this->summary($user, $reminders));
    }

    /**
     * Mark every active reminder as read.
     */
    public function markAllRead(Request $request, ReminderService $reminders): JsonResponse
    {
        $user = $request->user();
        $current = $reminders->forUser($user);
        $keys = array_map(fn (Reminder $reminder) => $reminder->key, $current);

        if ($keys !== []) {
            $existing = ReminderState::query()
                ->where('user_id', $user->id)
                ->whereIn('reminder_key', $keys)
                ->get()
                ->keyBy('reminder_key');

            foreach ($keys as $key) {
                $state = $existing->get($key) ?? new ReminderState([
                    'user_id' => $user->id,
                    'reminder_key' => $key,
                ]);

                if ($state->dismissed_at !== null || $state->read_at !== null) {
                    continue;
                }

                $state->read_at = now();
                $state->save();
            }
        }

        return response()->json($this->summary($user, $reminders));
    }

    /**
     * Hide one reminder from the inbox until its underlying state changes.
     */
    public function dismiss(Request $request, ReminderService $reminders): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:191'],
        ]);

        $user = $request->user();
        $this->ensureCurrentKey($user, $reminders, $data['key']);

        $state = ReminderState::query()->firstOrNew([
            'user_id' => $user->id,
            'reminder_key' => $data['key'],
        ]);

        if ($state->read_at === null) {
            $state->read_at = now();
        }

        $state->dismissed_at = now();
        $state->save();

        return response()->json($this->summary($user, $reminders));
    }

    /**
     * Send a test push notification to every device subscribed by this user.
     */
    public function test(Request $request, PushSender $sender): JsonResponse
    {
        if (! $sender->isConfigured()) {
            return response()->json([
                'message' => __('Web Push is not configured on the server yet. Add VAPID keys and try again.'),
            ], 422);
        }

        $user = $request->user();
        $subscriptions = $user->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return response()->json([
                'message' => __('No devices have notifications enabled yet. Enable notifications on this device first.'),
            ], 422);
        }

        $payload = [
            'title' => __('Dayflow test notification'),
            'body' => __('Reminders are working on this device. We will nudge you when tasks, renewals, deadlines, or budgets need attention.'),
            'url' => route('dashboard'),
            'tag' => 'dayflow-test-'.now()->timestamp,
            'type' => 'test',
            'group' => 'test',
            'icon' => '/icons/icon-192.png',
            'badge' => '/icons/badge-72.png',
        ];

        $sent = 0;
        $failed = 0;
        $expired = 0;

        foreach ($subscriptions as $subscription) {
            $outcome = $sender->send($subscription, $payload);

            if ($outcome === PushOutcome::Sent) {
                $sent++;
                $subscription->forceFill(['last_used_at' => now()])->save();
            } elseif ($outcome === PushOutcome::Expired) {
                $expired++;
                $subscription->delete();
            } else {
                $failed++;
            }
        }

        if ($sent === 0) {
            return response()->json([
                'message' => __('The test notification could not be delivered. Try re-enabling notifications on this device.'),
                'sent' => 0,
                'failed' => $failed,
                'expired' => $expired,
            ], 422);
        }

        return response()->json([
            'message' => __('Test notification sent to :count device(s).', ['count' => $sent]),
            'sent' => $sent,
            'failed' => $failed,
            'expired' => $expired,
        ]);
    }

    private function ensureCurrentKey(User $user, ReminderService $reminders, string $key): void
    {
        $keys = array_map(fn (Reminder $reminder) => $reminder->key, $reminders->forUser($user));

        abort_unless(in_array($key, $keys, true), 404, 'This reminder is no longer active.');
    }

    /**
     * @return array{reminders: list<array<string, mixed>>, unread_count: int, generated_at: string}
     */
    private function summary(User $user, ReminderService $reminders): array
    {
        $current = $reminders->forUser($user);
        $keys = array_map(fn (Reminder $reminder) => $reminder->key, $current);

        $states = $keys === []
            ? collect()
            : ReminderState::query()
                ->where('user_id', $user->id)
                ->whereIn('reminder_key', $keys)
                ->get()
                ->keyBy('reminder_key');

        $items = [];

        foreach ($current as $reminder) {
            $state = $states->get($reminder->key);

            if ($state?->dismissed_at !== null) {
                continue;
            }

            $items[] = $reminder->toArray() + ['read' => $state?->read_at !== null];
        }

        return [
            'reminders' => $items,
            'unread_count' => count(array_filter($items, fn (array $item) => ! $item['read'])),
            'generated_at' => now()->toIso8601String(),
        ];
    }
}
