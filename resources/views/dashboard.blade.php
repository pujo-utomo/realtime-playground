<x-app-layout>
    @php
        $dashboardState = [
            'taskCounts' => $taskCounts,
            'recentTasks' => $recentTasks,
            'recentActivities' => $recentActivities,
        ];
    @endphp

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12" data-realtime-dashboard data-user-id="{{ auth()->id() }}">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <script type="application/json" data-dashboard-state>@json($dashboardState)</script>

            <div class="grid gap-4 sm:grid-cols-3">
                @foreach (['todo' => 'Todo', 'doing' => 'Doing', 'done' => 'Done'] as $status => $label)
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
                            <p class="mt-2 text-3xl font-semibold text-gray-900 dark:text-gray-100" data-task-count="{{ $status }}">{{ $taskCounts[$status] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between gap-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('Recent Tasks') }}</h3>
                        <a href="{{ route('tasks.create') }}" wire:navigate class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                            {{ __('New task') }}
                        </a>
                    </div>

                    <div class="mt-6 divide-y divide-gray-200 dark:divide-gray-700" data-recent-tasks>
                        @forelse ($recentTasks as $task)
                            <a href="{{ route('tasks.show', $task['id']) }}" wire:navigate class="block py-4" data-task-row="{{ $task['id'] }}">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $task['title'] }}</p>
                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ ucfirst($task['status']) }} · {{ ucfirst($task['priority']) }}</p>
                                    </div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $task['updated_at_human'] }}</p>
                                </div>
                            </a>
                        @empty
                            <div class="py-8 text-center text-gray-500 dark:text-gray-400" data-empty-tasks>
                                {{ __('No tasks yet.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('Recent Activity') }}</h3>

                    <div class="mt-6 divide-y divide-gray-200 dark:divide-gray-700" data-recent-activities>
                        @forelse ($recentActivities as $activity)
                            <div class="py-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-gray-100">
                                            {{ ucfirst($activity['action_label']) }}
                                        </p>
                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $activity['title'] }}
                                        </p>
                                    </div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $activity['created_at_human'] }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-gray-500 dark:text-gray-400" data-empty-activities>
                                {{ __('No activity yet.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
