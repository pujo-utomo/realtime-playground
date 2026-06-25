<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardCacheService
{
    private const TTL_SECONDS = 300;

    /**
     * Get the cached dashboard summary for a user.
     *
     * @return array{
     *     taskCounts: array{todo: int, doing: int, done: int},
     *     recentTasks: list<array<string, mixed>>,
     *     recentActivities: list<array<string, mixed>>
     * }
     */
    public function forUser(User $user): array
    {
        return Cache::remember($this->key($user->id), self::TTL_SECONDS, fn () => [
            'taskCounts' => [
                'todo' => (clone $user->tasks())->where('status', 'todo')->count(),
                'doing' => (clone $user->tasks())->where('status', 'doing')->count(),
                'done' => (clone $user->tasks())->where('status', 'done')->count(),
            ],
            'recentTasks' => $user->tasks()
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (Task $task) => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status,
                    'priority' => $task->priority,
                    'updated_at_human' => $task->updated_at->diffForHumans(),
                ])
                ->all(),
            'recentActivities' => $user->activityLogs()
                ->with('task')
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(fn ($activity) => [
                    'action_label' => $activity->actionLabel(),
                    'title' => $activity->metadata['title'] ?? $activity->task?->title ?? 'Deleted task',
                    'created_at_human' => $activity->created_at->diffForHumans(),
                ])
                ->all(),
        ]);
    }

    /**
     * Forget a user's cached dashboard summary.
     */
    public function forget(int $userId): void
    {
        Cache::forget($this->key($userId));
    }

    /**
     * Get the cache key for a user's dashboard.
     */
    public function key(int $userId): string
    {
        return "dashboard:user:{$userId}";
    }
}
