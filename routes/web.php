<?php

use App\Http\Controllers\ChatHistoryController;
use App\Http\Controllers\ToolLogController;
use App\Livewire\Admin\UserRoles;
use App\Livewire\Approvals\ApprovalQueue;
use App\Livewire\Chat\ChatWindow;
use App\Livewire\Dashboard\HealthDashboard;
use App\Livewire\Projects\ThresholdManager;
use App\Livewire\Scan\ScanProgress;
use App\Livewire\Settings\AiSettingsForm;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The whole app needs a signed-in user: it holds database credentials and can
// run approved SQL. Login, registration and password reset are in auth.php.
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', HealthDashboard::class)->name('dashboard');
    Route::get('/chat', ChatWindow::class)->name('chat');
    Route::get('/chat/history', [ChatHistoryController::class, 'index'])->name('chat.history');
    Route::get('/chat/history/{session}', [ChatHistoryController::class, 'show'])->name('chat.history.show');
    Route::get('/approvals', ApprovalQueue::class)->name('approvals');

    Route::get('/settings/ai', AiSettingsForm::class)->middleware('permission:manage-ai-settings')->name('settings.ai');
    Route::get('/thresholds', ThresholdManager::class)->name('thresholds');
    Route::get('/scan', ScanProgress::class)->name('scan');
    Route::get('/admin/users', UserRoles::class)->middleware('role:admin')->name('admin.users');

    Route::get('/switch-project/{project}', function (Request $request, Project $project) {
        session(['active_project_id' => $project->id]);

        // Only known pages are accepted as a return target, never an arbitrary URL.
        $target = $request->query('to');
        $allowed = ['dashboard', 'chat', 'approvals', 'thresholds', 'scan'];

        return redirect()->route(in_array($target, $allowed, true) ? $target : 'dashboard');
    })->name('switch-project');

    Route::get('/tools/logs', [ToolLogController::class, 'index'])->name('tools.logs');
});

require __DIR__.'/auth.php';
