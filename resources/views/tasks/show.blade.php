<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $task->title }}
            </h2>
            <a href="{{ route('tasks.edit', $task) }}" wire:navigate class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                {{ __('Edit') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 text-sm text-green-700 dark:text-green-300">
                        {{ session('status') }}
                    </div>
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-wrap gap-2 text-xs font-semibold uppercase tracking-widest">
                        <span class="rounded-md bg-gray-100 px-2 py-1 text-gray-700 dark:bg-gray-700 dark:text-gray-200">{{ $task->status }}</span>
                        <span class="rounded-md bg-indigo-50 px-2 py-1 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-200">{{ $task->priority }}</span>
                    </div>

                    <div class="mt-6 text-gray-900 dark:text-gray-100">
                        @if ($task->description)
                            <p class="whitespace-pre-line">{{ $task->description }}</p>
                        @else
                            <p class="text-gray-500 dark:text-gray-400">{{ __('No description.') }}</p>
                        @endif
                    </div>

                    <dl class="mt-8 grid gap-4 text-sm text-gray-600 dark:text-gray-400 sm:grid-cols-2">
                        <div>
                            <dt class="font-medium text-gray-900 dark:text-gray-100">{{ __('Created') }}</dt>
                            <dd class="mt-1">{{ $task->created_at->format('M j, Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-900 dark:text-gray-100">{{ __('Updated') }}</dt>
                            <dd class="mt-1">{{ $task->updated_at->format('M j, Y H:i') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-8 flex items-center justify-between gap-3">
                        <a href="{{ route('tasks.index') }}" wire:navigate class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-200">
                            {{ __('Back to tasks') }}
                        </a>

                        <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                            @csrf
                            @method('DELETE')
                            <x-danger-button>{{ __('Delete') }}</x-danger-button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
