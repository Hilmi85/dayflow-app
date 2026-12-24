<?php

namespace App\Notifications;

use App\Enums\PushOutcome;
use App\Models\PushSubscription;
use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\LoggerInterface;

/**
 * Web Push sender backed by minishlink/web-push with VAPID authentication.
 */
class WebPushSender implements PushSender
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function isConfigured(): bool
    {
        return filled(config('reminders.webpush.public_key'))
            && filled(config('reminders.webpush.private_key'));
    }

    public function send(PushSubscription $subscription, array $payload): PushOutcome
    {
        if (! $this->isConfigured()) {
            return PushOutcome::Failed;
        }

        try {
            $webPush = new WebPush(
                auth: [
                    'VAPID' => [
                        'subject' => (string) config('reminders.webpush.subject'),
                        'publicKey' => (string) config('reminders.webpush.public_key'),
                        'privateKey' => (string) config('reminders.webpush.private_key'),
                    ],
                ],
                defaultOptions: [
                    'TTL' => (int) config('reminders.webpush.ttl', 60 * 60 * 24 * 7),
                ],
                client: new Client([
                    'timeout' => (int) config('reminders.webpush.timeout', 10),
                    'connect_timeout' => 5,
                ]),
                logger: $this->logger,
            );

            $subscriptionPayload = new Subscription(
                $subscription->endpoint,
                $subscription->public_key,
                $subscription->auth_token,
                $subscription->content_encoding ?: 'aes128gcm',
            );

            $report = $webPush->sendOneNotification(
                $subscriptionPayload,
                json_encode($payload, JSON_THROW_ON_ERROR),
            );
        } catch (\Throwable $exception) {
            report($exception);

            return PushOutcome::Failed;
        }

        if ($report->isSuccess()) {
            return PushOutcome::Sent;
        }

        return $report->isSubscriptionExpired() ? PushOutcome::Expired : PushOutcome::Failed;
    }
}
