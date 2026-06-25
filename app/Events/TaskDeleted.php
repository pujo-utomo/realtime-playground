<?php

namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskDeleted implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public int $taskId;

    public int $userId;

    public string $title;

    public string $status;

    public string $priority;

    /**
     * Create a new event instance.
     */
    public function __construct(Task $task)
    {
        $this->taskId = $task->id;
        $this->userId = $task->user_id;
        $this->title = $task->title;
        $this->status = $task->status;
        $this->priority = $task->priority;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("users.{$this->userId}.tasks"),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'TaskDeleted';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->taskId,
            'title' => $this->title,
            'status' => $this->status,
            'priority' => $this->priority,
            'activity' => [
                'action_label' => 'deleted task',
                'title' => $this->title,
                'created_at_human' => 'just now',
            ],
        ];
    }
}
