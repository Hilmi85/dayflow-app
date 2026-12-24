<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'onboarding_completed_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Reminder categories that can be enabled or disabled by the user.
     *
     * @var list<string>
     */
    public const REMINDER_TYPES = ['tasks', 'subscriptions', 'projects', 'budgets'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'must_change_password' => 'boolean',
            'notification_preferences' => 'array',
            'password' => 'hashed',
        ];
    }

    /**
     * Reminder preferences merged over the defaults (everything enabled).
     *
     * @return array{enabled: bool, tasks: bool, subscriptions: bool, projects: bool, budgets: bool}
     */
    public function notificationPreferences(): array
    {
        $defaults = [
            'enabled' => true,
            'tasks' => true,
            'subscriptions' => true,
            'projects' => true,
            'budgets' => true,
        ];

        $raw = $this->attributes['notification_preferences'] ?? null;

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        $stored = is_array($raw) ? $raw : [];
        $preferences = $defaults;

        foreach (array_keys($defaults) as $key) {
            if (array_key_exists($key, $stored)) {
                $preferences[$key] = (bool) $stored[$key];
            }
        }

        return $preferences;
    }

    /**
     * Whether reminders of the given category should be shown or pushed for this user.
     */
    public function wantsReminder(string $type): bool
    {
        if (! in_array($type, self::REMINDER_TYPES, true)) {
            return false;
        }

        $preferences = $this->notificationPreferences();

        return $preferences['enabled'] && $preferences[$type];
    }

    /**
     * Persist only the provided preference keys, keeping the rest unchanged.
     *
     * @param  array<string, mixed>  $values
     */
    public function updateNotificationPreferences(array $values): void
    {
        $preferences = $this->notificationPreferences();

        foreach (['enabled', ...self::REMINDER_TYPES] as $key) {
            if (array_key_exists($key, $values)) {
                $preferences[$key] = (bool) $values[$key];
            }
        }

        $this->forceFill(['notification_preferences' => $preferences])->save();
    }

    /**
     * Two-letter initials for compact avatar badges.
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '?';
        }

        $first = mb_substr($words[0], 0, 1);
        $last = count($words) > 1 ? mb_substr($words[count($words) - 1], 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /**
     * @return HasMany<FinanceCategory, $this>
     */
    public function financeCategories(): HasMany
    {
        return $this->hasMany(FinanceCategory::class);
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * @return HasMany<Budget, $this>
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    /**
     * @return HasMany<NoteCategory, $this>
     */
    public function noteCategories(): HasMany
    {
        return $this->hasMany(NoteCategory::class);
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * @return HasMany<Tag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<PushSubscription, $this>
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }

    /**
     * @return HasMany<ReminderState, $this>
     */
    public function reminderStates(): HasMany
    {
        return $this->hasMany(ReminderState::class);
    }
}
