<?php

namespace Tests\Support;

use App\Enums\PushOutcome;
use App\Models\PushSubscription;
use App\Notifications\PushSender;

/**
 * In-memory PushSender for feature tests. Records payloads per endpoint and
 * replies with outcomes configured by the test.
 */
class FakePushSender implements PushSender
{
    /** @var list<array{subscription: PushSubscription, payload: array<string, mixed>}> */
    public array $sent = [];

    /** @var list<array{id: int, outcome: PushOutcome, index: int}> */
    public array $attempts = [];

    private bool $configured = true;

    /** @var list<PushOutcome>|null */
    private ?array $queuedOutcomes = null;

    private int $attemptIndex = 0;

    public function setConfigured(bool $configured): self
    {
        $this->configured = $configured;

        return $this;
    }

    /**
     * Queue outcomes returned in order for subsequent send() calls.
     *
     * @param  list<PushOutcome>  $outcomes
     */
    public function queueOutcomes(array $outcomes): self
    {
        $this->queuedOutcomes = array_values($outcomes);
        $this->attemptIndex = 0;

        return $this;
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function send(PushSubscription $subscription, array $payload): PushOutcome
    {
        $outcome = $this->queuedOutcomes[$this->attemptIndex] ?? PushOutcome::Sent;
        $this->attemptIndex++;

        $this->attempts[] = ['id' => $subscription->id, 'outcome' => $outcome, 'index' => $this->attemptIndex];

        if ($outcome === PushOutcome::Sent) {
            $this->sent[] = ['subscription' => $subscription, 'payload' => $payload];
        }

        return $outcome;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function payloads(): array
    {
        return array_map(fn (array $call) => $call['payload'], $this->sent);
    }
}
