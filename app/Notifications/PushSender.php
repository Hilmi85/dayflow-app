<?php

namespace App\Notifications;

use App\Enums\PushOutcome;
use App\Models\PushSubscription;

interface PushSender
{
    /**
     * Whether the server has valid Web Push credentials configured.
     */
    public function isConfigured(): bool;

    /**
     * Send a JSON payload to one browser push subscription.
     *
     * @param  array<string, mixed>  $payload
     */
    public function send(PushSubscription $subscription, array $payload): PushOutcome;
}
