<?php

use App\Events\TaskCreated;
use App\Events\TaskDeleted;
use App\Events\TaskStatusChanged;
use App\Events\TaskUpdated;
use App\Jobs\WriteTaskActivityLog;
use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

test('guests are redirected away from tasks', function () {
    $this->get(route('tasks.index'))->assertRedirect(route('login'));
});

test('users can create tasks', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Ship realtime board',
            'description' => 'Build the task CRUD first.',
            'status' => 'todo',
            'priority' => 'high',
        ]);

    $task = Task::query()->first();

    $response->assertRedirect(route('tasks.show', $task));
    expect($task->user)->is($user);

    $this->assertDatabaseHas('tasks', [
        'user_id' => $user->id,
        'title' => 'Ship realtime board',
        'description' => 'Build the task CRUD first.',
        'status' => 'todo',
        'priority' => 'high',
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $user->id,
        'task_id' => $task->id,
        'action' => ActivityLog::ACTION_CREATED,
    ]);
});

test('creating a task dispatches an activity log job', function () {
    Queue::fake();

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Queue activity log',
            'description' => null,
            'status' => 'todo',
            'priority' => 'medium',
        ]);

    $task = Task::query()->firstOrFail();

    Queue::assertPushed(WriteTaskActivityLog::class, function (WriteTaskActivityLog $job) use ($user, $task) {
        return $job->userId === $user->id
            && $job->taskId === $task->id
            && $job->action === ActivityLog::ACTION_CREATED
            && $job->metadata['title'] === 'Queue activity log'
            && $job->queue === 'activity';
    });
});

test('users can view and filter their own tasks', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    Task::factory()->for($user)->create([
        'title' => 'Visible task',
        'status' => 'doing',
        'priority' => 'high',
    ]);
    Task::factory()->for($user)->create([
        'title' => 'Filtered out',
        'status' => 'todo',
        'priority' => 'low',
    ]);
    Task::factory()->for($otherUser)->create([
        'title' => 'Someone else task',
        'status' => 'doing',
        'priority' => 'high',
    ]);

    $this
        ->actingAs($user)
        ->get(route('tasks.index', ['status' => 'doing', 'priority' => 'high']))
        ->assertOk()
        ->assertSee('Visible task')
        ->assertDontSee('Filtered out')
        ->assertDontSee('Someone else task');
});

test('users can update their own tasks', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create([
        'title' => 'Draft task',
        'status' => 'todo',
        'priority' => 'medium',
    ]);

    $this
        ->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'title' => 'Updated task',
            'description' => 'Ready for the next phase.',
            'status' => 'done',
            'priority' => 'low',
        ])
        ->assertRedirect(route('tasks.show', $task));

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => 'Updated task',
        'description' => 'Ready for the next phase.',
        'status' => 'done',
        'priority' => 'low',
    ]);

    $activity = ActivityLog::query()
        ->where('task_id', $task->id)
        ->where('action', ActivityLog::ACTION_STATUS_CHANGED)
        ->firstOrFail();

    expect($activity->metadata['changes']['status'])
        ->toHaveKey('from', 'todo')
        ->toHaveKey('to', 'done');
});

test('users can delete their own tasks', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create();

    $this
        ->actingAs($user)
        ->delete(route('tasks.destroy', $task))
        ->assertRedirect(route('tasks.index'));

    $this->assertDatabaseMissing('tasks', [
        'id' => $task->id,
    ]);

    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $user->id,
        'task_id' => null,
        'action' => ActivityLog::ACTION_DELETED,
    ]);
});

test('users cannot manage another users tasks', function () {
    $user = User::factory()->create();
    $task = Task::factory()->create();

    $this->actingAs($user)->get(route('tasks.show', $task))->assertNotFound();

    $this
        ->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'title' => 'Hijacked task',
            'description' => null,
            'status' => 'done',
            'priority' => 'high',
        ])
        ->assertNotFound();

    $this->actingAs($user)->delete(route('tasks.destroy', $task))->assertNotFound();

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id,
        'title' => $task->title,
    ]);
});

test('task input is validated', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => '',
            'description' => str_repeat('a', 2001),
            'status' => 'blocked',
            'priority' => 'urgent',
        ])
        ->assertSessionHasErrors(['title', 'description', 'status', 'priority']);
});

test('dashboard shows recent task activity', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create([
        'title' => 'Review queue plan',
    ]);

    ActivityLog::factory()->for($user)->for($task)->create([
        'action' => ActivityLog::ACTION_UPDATED,
        'metadata' => [
            'title' => 'Review queue plan',
        ],
    ]);

    $this
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Recent Activity')
        ->assertSee('Updated task')
        ->assertSee('Review queue plan');
});

test('dashboard summary is cached and invalidated when tasks change', function () {
    Cache::flush();

    $user = User::factory()->create();
    Task::factory()->for($user)->create([
        'title' => 'Cached dashboard task',
        'status' => 'todo',
    ]);

    $cacheKey = app(DashboardCacheService::class)->key($user->id);

    $this
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Cached dashboard task');

    expect(Cache::has($cacheKey))->toBeTrue();

    $this
        ->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Fresh task after cache',
            'description' => null,
            'status' => 'doing',
            'priority' => 'medium',
        ])
        ->assertRedirect();

    expect(Cache::has($cacheKey))->toBeFalse();

    $this
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Fresh task after cache');
});

test('task changes dispatch realtime events', function () {
    Event::fake([
        TaskCreated::class,
        TaskUpdated::class,
        TaskDeleted::class,
        TaskStatusChanged::class,
    ]);

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('tasks.store'), [
            'title' => 'Broadcast me',
            'description' => null,
            'status' => 'todo',
            'priority' => 'medium',
        ]);

    $task = Task::query()->firstOrFail();

    Event::assertDispatched(TaskCreated::class, fn (TaskCreated $event) => $event->task->is($task));

    $this
        ->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'title' => 'Broadcast title update',
            'description' => null,
            'status' => 'todo',
            'priority' => 'medium',
        ]);

    Event::assertDispatched(TaskUpdated::class);

    $this
        ->actingAs($user)
        ->patch(route('tasks.update', $task), [
            'title' => 'Broadcast title update',
            'description' => null,
            'status' => 'done',
            'priority' => 'medium',
        ]);

    Event::assertDispatched(TaskStatusChanged::class, fn (TaskStatusChanged $event) => $event->from === 'todo' && $event->to === 'done');

    $this->actingAs($user)->delete(route('tasks.destroy', $task));

    Event::assertDispatched(TaskDeleted::class, fn (TaskDeleted $event) => $event->taskId === $task->id);
});

test('task realtime events broadcast on the owning users private channel', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create();

    $channels = (new TaskCreated($task))->broadcastOn();

    expect($channels[0]->name)->toBe("private-users.{$user->id}.tasks");
});
