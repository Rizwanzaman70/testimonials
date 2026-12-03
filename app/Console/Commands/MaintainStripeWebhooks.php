<?php

namespace App\Console\Commands;

use App\Services\StripeWebhookProcessor;
use Illuminate\Console\Command;

class MaintainStripeWebhooks extends Command
{
    protected $signature = 'testimonials:maintain-webhooks';

    protected $description = 'Retry unresolved Stripe events and prune processed payloads';

    public function handle(StripeWebhookProcessor $processor): int
    {
        $failed = $processor->maintain();
        if ($failed > 0) {
            $this->error($failed.' Stripe events still require attention.');

            return self::FAILURE;
        }

        $this->info('Stripe webhook maintenance completed.');

        return self::SUCCESS;
    }
}
