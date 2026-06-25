import './bootstrap';

let dashboardChannel = null;
let dashboardChannelName = null;

const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
})[character]);

const ucfirst = (value) => {
    const text = String(value ?? '');

    return text.charAt(0).toUpperCase() + text.slice(1);
};

const normalizeTask = (payload) => ({
    id: payload.id,
    title: payload.title,
    status: payload.status,
    priority: payload.priority,
    updated_at_human: 'just now',
});

const initRealtimeDashboard = () => {
    const dashboard = document.querySelector('[data-realtime-dashboard]');

    if (!dashboard || !window.Echo) {
        if (dashboardChannelName && window.Echo) {
            window.Echo.leave(dashboardChannelName);
            dashboardChannel = null;
            dashboardChannelName = null;
        }

        return;
    }

    if (dashboard.dataset.realtimeInitialized === 'true') {
        return;
    }

    dashboard.dataset.realtimeInitialized = 'true';

    const userId = dashboard.dataset.userId;
    const channelName = `users.${userId}.tasks`;

    if (dashboardChannelName && dashboardChannelName !== channelName) {
        window.Echo.leave(dashboardChannelName);
        dashboardChannel = null;
    }

    dashboardChannelName = channelName;
    const stateElement = dashboard.querySelector('[data-dashboard-state]');
    const recentTasksElement = dashboard.querySelector('[data-recent-tasks]');
    const recentActivitiesElement = dashboard.querySelector('[data-recent-activities]');
    const taskCounts = {
        todo: dashboard.querySelector('[data-task-count="todo"]'),
        doing: dashboard.querySelector('[data-task-count="doing"]'),
        done: dashboard.querySelector('[data-task-count="done"]'),
    };

    const state = stateElement ? JSON.parse(stateElement.textContent) : {
        taskCounts: { todo: 0, doing: 0, done: 0 },
        recentTasks: [],
        recentActivities: [],
    };

    const renderCounts = () => {
        Object.entries(taskCounts).forEach(([status, element]) => {
            if (element) {
                element.textContent = state.taskCounts[status] ?? 0;
            }
        });
    };

    const renderTasks = () => {
        if (!recentTasksElement) {
            return;
        }

        if (state.recentTasks.length === 0) {
            recentTasksElement.innerHTML = `
                <div class="py-8 text-center text-gray-500 dark:text-gray-400" data-empty-tasks>
                    No tasks yet.
                </div>
            `;

            return;
        }

        recentTasksElement.innerHTML = state.recentTasks.slice(0, 5).map((task) => `
            <a href="/tasks/${task.id}" wire:navigate class="block py-4" data-task-row="${task.id}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-medium text-gray-900 dark:text-gray-100">${escapeHtml(task.title)}</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">${ucfirst(task.status)} · ${ucfirst(task.priority)}</p>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">${escapeHtml(task.updated_at_human)}</p>
                </div>
            </a>
        `).join('');
    };

    const renderActivities = () => {
        if (!recentActivitiesElement) {
            return;
        }

        if (state.recentActivities.length === 0) {
            recentActivitiesElement.innerHTML = `
                <div class="py-8 text-center text-gray-500 dark:text-gray-400" data-empty-activities>
                    No activity yet.
                </div>
            `;

            return;
        }

        recentActivitiesElement.innerHTML = state.recentActivities.slice(0, 5).map((activity) => `
            <div class="py-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-medium text-gray-900 dark:text-gray-100">${ucfirst(escapeHtml(activity.action_label))}</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">${escapeHtml(activity.title)}</p>
                    </div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">${escapeHtml(activity.created_at_human)}</p>
                </div>
            </div>
        `).join('');
    };

    const prependActivity = (activity) => {
        if (!activity) {
            return;
        }

        state.recentActivities = [
            activity,
            ...state.recentActivities,
        ].slice(0, 5);
    };

    const upsertRecentTask = (task) => {
        state.recentTasks = [
            task,
            ...state.recentTasks.filter((recentTask) => recentTask.id !== task.id),
        ].slice(0, 5);
    };

    const removeRecentTask = (taskId) => {
        state.recentTasks = state.recentTasks.filter((task) => task.id !== taskId);
    };

    const incrementStatus = (status, amount) => {
        if (!Object.prototype.hasOwnProperty.call(state.taskCounts, status)) {
            return;
        }

        state.taskCounts[status] = Math.max(0, state.taskCounts[status] + amount);
    };

    const renderDashboard = () => {
        renderCounts();
        renderTasks();
        renderActivities();
    };

    if (dashboardChannel) {
        window.Echo.leave(dashboardChannelName);
    }

    dashboardChannel = window.Echo.private(channelName);

    dashboardChannel.listen('.TaskCreated', (payload) => {
        incrementStatus(payload.status, 1);
        upsertRecentTask(normalizeTask(payload));
        prependActivity(payload.activity);
        renderDashboard();
    });

    dashboardChannel.listen('.TaskUpdated', (payload) => {
        upsertRecentTask(normalizeTask(payload));
        prependActivity(payload.activity);
        renderDashboard();
    });

    dashboardChannel.listen('.TaskStatusChanged', (payload) => {
        incrementStatus(payload.from, -1);
        incrementStatus(payload.to, 1);
        upsertRecentTask(normalizeTask(payload));
        prependActivity(payload.activity);
        renderDashboard();
    });

    dashboardChannel.listen('.TaskDeleted', (payload) => {
        incrementStatus(payload.status, -1);
        removeRecentTask(payload.id);
        prependActivity(payload.activity);
        renderDashboard();
    });
};

document.addEventListener('DOMContentLoaded', initRealtimeDashboard);
document.addEventListener('livewire:navigated', initRealtimeDashboard);
