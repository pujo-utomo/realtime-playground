<?php

namespace App\Services;

use App\Jobs\WriteTaskActivityLog;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;

class TaskActivityLogger
{
    /**
     * Record a task creation activity.
     */
    public function created(User $user, Task $task): void
    {
        $this->record($user, $task->id, ActivityLog::ACTION_CREATED, [
            'title' => $task->title,
            'status' => $task->status,
            'priority' => $task->priority,
        ]);
    }

    /**
     * Record a task update activity.
     *
     * @param  array<string, mixed>  $changes
     */
    public function updated(User $user, Task $task, array $changes): void
    {
        $action = array_key_exists('status', $changes)
            ? ActivityLog::ACTION_STATUS_CHANGED
            : ActivityLog::ACTION_UPDATED;

        $this->record($user, $task->id, $action, [
            'title' => $task->title,
            'changes' => $changes,
        ]);
    }

    /**
     * Record a task deletion activity.
     */
    public function deleted(User $user, Task $task): void
    {
        $this->record($user, null, ActivityLog::ACTION_DELETED, [
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'priority' => $task->priority,
        ]);
    }

    /**
     * Persist an activity log entry for a task.
     *
     * @param  array<string, mixed>  $metadata
     */
    private function record(User $user, ?int $taskId, string $action, array $metadata): void
    {
        WriteTaskActivityLog::dispatch($user->id, $taskId, $action, $metadata);
    }
}
