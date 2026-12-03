<?php

namespace App\Console\Commands;

use App\Models\AssetCleanupTask;
use App\Services\RetentionService;
use Illuminate\Console\Command;

class PurgeExpiredData extends Command
{
    protected $signature = 'testimonials:purge-expired';

    protected $description = 'Purge expired recoverable records and retry durable private asset cleanup tasks';

    public function handle(RetentionService $retention): int
    {
        $retention->purgeExpired();
        $failures = $retention->cleanupDue();
        $pending = AssetCleanupTask::query()->whereNull('completed_at')->count();
        $this->info('Pending asset cleanup tasks: '.$pending);

        if ($failures > 0 || AssetCleanupTask::query()->whereNull('completed_at')->where('attempts', '>=', 5)->exists()) {
            $this->error('Asset cleanup requires attention; pending tasks are retained for retry.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
