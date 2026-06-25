<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'task_id', 'action', 'metadata'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const ACTION_CREATED = 'task_created';

    public const ACTION_UPDATED = 'task_updated';

    public const ACTION_DELETED = 'task_deleted';

    public const ACTION_STATUS_CHANGED = 'task_status_changed';

    public const ACTION_LABELS = [
        self::ACTION_CREATED => 'created task',
        self::ACTION_UPDATED => 'updated task',
        self::ACTION_DELETED => 'deleted task',
        self::ACTION_STATUS_CHANGED => 'changed task status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /**
     * Get the user that performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related task, if it still exists.
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Get a human-readable label for the action.
     */
    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }
}
