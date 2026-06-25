<?php

use App\Http\Controllers\TaskController;
use App\Services\DashboardCacheService;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function (DashboardCacheService $dashboardCache) {
        $dashboard = $dashboardCache->forUser(request()->user());

        return view('dashboard', [
            'taskCounts' => $dashboard['taskCounts'],
            'recentTasks' => $dashboard['recentTasks'],
            'recentActivities' => $dashboard['recentActivities'],
        ]);
    })->name('dashboard');

    Route::resource('tasks', TaskController::class);
});

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
