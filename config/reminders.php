<?php

return [
    // How many days ahead an upcoming task, renewal, or project deadline starts being reminded.
    'upcoming_days' => (int) env('REMINDER_UPCOMING_DAYS', 3),

    // Budget spending at or above this percentage triggers a warning; 100% triggers an exceeded alert.
    'budget_warning_percent' => 80,

    // Maximum push notifications sent to one user per dispatch run; remaining reminders wait for the next run.
    'max_pushes_per_run' => max(1, (int) env('REMINDER_MAX_PUSHES_PER_RUN', 5)),

    // Shared secret Vercel Sends as "Authorization: Bearer <secret>" to POST /cron/reminders.
    'cron_secret' => env('CRON_SECRET'),

    'webpush' => [
        // VAPID subject: a contact mailto: address or https URL for the push service operator.
        'subject' => env('WEBPUSH_VAPID_SUBJECT') ?: 'mailto:'.env('MAIL_FROM_ADDRESS', 'hello@dayflow.test'),
        'public_key' => env('WEBPUSH_VAPID_PUBLIC_KEY'),
        'private_key' => env('WEBPUSH_VAPID_PRIVATE_KEY'),
        // How long the push service keeps an undelivered notification (seconds).
        'ttl' => (int) env('WEBPUSH_TTL', 60 * 60 * 24 * 7),
        'timeout' => (int) env('WEBPUSH_TIMEOUT', 10),
    ],
];
