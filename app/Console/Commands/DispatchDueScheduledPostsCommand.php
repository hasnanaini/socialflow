<?php

namespace App\Console\Commands;

use App\Jobs\ProcessScheduledPostJob;
use App\Models\PlatformSetting;
use App\Models\ScheduledPost;
use App\Services\WorkspaceContextService;
use Illuminate\Console\Command;

class DispatchDueScheduledPostsCommand extends Command
{
    protected $signature = 'socialflow:dispatch-due-posts';

    protected $description = 'Memproses antrean publikasi dan pengingat WhatsApp Status yang telah memasuki jadwal tayang.';

    public function handle(): int
    {
        PlatformSetting::setValue('cron_last_heartbeat_at', now()->toIso8601String());
        app(WorkspaceContextService::class)->syncAllExpiredSubscriptions();

        $dueJobs = ScheduledPost::query()
            ->whereIn('status', ['Pending', 'Scheduled Reminder'])
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->limit(100)
            ->get();

        foreach ($dueJobs as $job) {
            ProcessScheduledPostJob::dispatch($job->id);
        }

        $this->info("Dispatched {$dueJobs->count()} due publication jobs.");

        return self::SUCCESS;
    }
}
