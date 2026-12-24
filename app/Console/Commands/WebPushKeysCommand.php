<?php

namespace App\Console\Commands;

use App\Notifications\VapidKeyGenerator;
use Illuminate\Console\Command;

class WebPushKeysCommand extends Command
{
    protected $signature = 'webpush:keys';

    protected $description = 'Generate VAPID keys for browser and mobile push notifications';

    public function handle(): int
    {
        try {
            $keys = VapidKeyGenerator::generate();
        } catch (\Throwable $exception) {
            $this->error('Could not generate VAPID keys: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Add these lines to your .env and to the production environment, then keep the private key secret:');
        $this->newLine();
        $this->line('WEBPUSH_VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('WEBPUSH_VAPID_PRIVATE_KEY='.$keys['privateKey']);
        $this->line('WEBPUSH_VAPID_SUBJECT=mailto:you@example.com');
        $this->newLine();
        $this->comment('Rotating the keys later invalidates existing device subscriptions; users simply re-enable notifications.');

        return self::SUCCESS;
    }
}
