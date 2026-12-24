<?php

namespace Tests\Feature\Notifications;

use App\Notifications\VapidKeyGenerator;
use Minishlink\WebPush\VAPID;
use Tests\TestCase;

class WebPushKeysCommandTest extends TestCase
{
    public function test_it_prints_a_valid_vapid_key_pair(): void
    {
        $this->artisan('webpush:keys')
            ->expectsOutputToContain('WEBPUSH_VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('WEBPUSH_VAPID_PRIVATE_KEY=')
            ->expectsOutputToContain('WEBPUSH_VAPID_SUBJECT=')
            ->assertSuccessful();

        $keys = VapidKeyGenerator::generate();

        $this->assertNotEmpty($keys['publicKey']);
        $this->assertNotEmpty($keys['privateKey']);
        $this->assertNotSame($keys['publicKey'], $keys['privateKey']);

        $validated = VAPID::validate([
            'subject' => 'mailto:test@example.com',
            'publicKey' => $keys['publicKey'],
            'privateKey' => $keys['privateKey'],
        ]);

        // validate() decodes the base64url strings into raw key material.
        $this->assertSame(65, strlen($validated['publicKey']));
        $this->assertSame(32, strlen($validated['privateKey']));
        $this->assertSame("\x04", $validated['publicKey'][0]);
    }

    public function test_generated_keys_differ_between_calls(): void
    {
        $first = VapidKeyGenerator::generate();
        $second = VapidKeyGenerator::generate();

        $this->assertNotSame($first['privateKey'], $second['privateKey']);
        $this->assertNotSame($first['publicKey'], $second['publicKey']);
    }
}
