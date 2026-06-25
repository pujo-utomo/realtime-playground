<?php

namespace App\Jobs;

use App\Models\ActivityLog;
use App\Services\DashboardCacheService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class WriteTaskActivityLog implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public int $userId,
        public ?int $taskId,
        public string $action,
        public array $metadata = [],
    ) {
        $this->onQueue('activity');
    }

    /**
     * Execute the job.
     */
    public function handle(DashboardCacheService $dashboardCache): void
    {
        ActivityLog::query()->create([
            'user_id' => $this->userId,
            'task_id' => $this->taskId,
            'action' => $this->action,
            'metadata' => $this->metadata,
        ]);

        $dashboardCache->forget($this->userId);
    }
}
