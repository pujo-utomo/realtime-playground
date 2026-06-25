<?php

namespace App\Http\Controllers;

use App\Events\TaskCreated;
use App\Events\TaskDeleted;
use App\Events\TaskStatusChanged;
use App\Events\TaskUpdated;
use App\Models\Task;
use App\Services\DashboardCacheService;
use App\Services\TaskActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Display the authenticated user's tasks.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Task::STATUSES)],
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
        ]);

        $tasks = $request->user()->tasks()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tasks.index', [
            'tasks' => $tasks,
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
            'filters' => $filters,
        ]);
    }

    /**
     * Show the form for creating a task.
     */
    public function create(): View
    {
        return view('tasks.create', [
            'task' => new Task(['status' => 'todo', 'priority' => 'medium']),
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
        ]);
    }

    /**
     * Store a newly created task.
     */
    public function store(Request $request, TaskActivityLogger $activityLogger, DashboardCacheService $dashboardCache): RedirectResponse
    {
        $task = $request->user()->tasks()->create($this->validatedTask($request));

        $dashboardCache->forget($request->user()->id);
        $activityLogger->created($request->user(), $task);
        TaskCreated::dispatch($task);

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Task created.');
    }

    /**
     * Display the specified task.
     */
    public function show(Request $request, Task $task): View
    {
        abort_unless($task->user()->is($request->user()), 404);

        return view('tasks.show', [
            'task' => $task,
        ]);
    }

    /**
     * Show the form for editing the specified task.
     */
    public function edit(Request $request, Task $task): View
    {
        abort_unless($task->user()->is($request->user()), 404);

        return view('tasks.edit', [
            'task' => $task,
            'statuses' => Task::STATUSES,
            'priorities' => Task::PRIORITIES,
        ]);
    }

    /**
     * Update the specified task.
     */
    public function update(Request $request, Task $task, TaskActivityLogger $activityLogger, DashboardCacheService $dashboardCache): RedirectResponse
    {
        abort_unless($task->user()->is($request->user()), 404);

        $original = $task->only(['title', 'description', 'status', 'priority']);

        $task->update($this->validatedTask($request));

        $changes = collect($task->only(['title', 'description', 'status', 'priority']))
            ->filter(fn ($value, $key) => $original[$key] !== $value)
            ->map(fn ($value, $key) => [
                'from' => $original[$key],
                'to' => $value,
            ])
            ->all();

        if ($changes !== []) {
            $dashboardCache->forget($request->user()->id);
            $activityLogger->updated($request->user(), $task, $changes);

            if (array_key_exists('status', $changes)) {
                TaskStatusChanged::dispatch($task, $changes['status']['from'], $changes['status']['to']);
            } else {
                TaskUpdated::dispatch($task);
            }
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Task updated.');
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Request $request, Task $task, TaskActivityLogger $activityLogger, DashboardCacheService $dashboardCache): RedirectResponse
    {
        abort_unless($task->user()->is($request->user()), 404);

        $dashboardCache->forget($request->user()->id);
        $activityLogger->deleted($request->user(), $task);
        TaskDeleted::dispatch($task);

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with('status', 'Task deleted.');
    }

    /**
     * Validate incoming task input.
     *
     * @return array<string, string|null>
     */
    private function validatedTask(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(Task::STATUSES)],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
        ]);
    }
}
