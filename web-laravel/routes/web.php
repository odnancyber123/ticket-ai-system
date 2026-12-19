<?php

use App\Http\Controllers\Admin\AiMonitorController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketExportController;
use App\Http\Controllers\TicketOverrideController;
use App\Http\Controllers\TicketStatusApiController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])
        ->middleware('throttle:ticket-create')
        ->name('tickets.store');

    Route::get('/tickets/export', [TicketExportController::class, 'export'])
        ->middleware('role:agent,admin')
        ->name('tickets.export');

    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/status-snapshot', [TicketStatusApiController::class, 'show'])
        ->middleware('throttle:ticket-status-poll')
        ->name('tickets.status-snapshot');

    Route::post('/tickets/{ticket}/override', [TicketOverrideController::class, 'store'])
        ->middleware('role:agent,admin')
        ->name('tickets.override');

    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])
        ->middleware('role:agent,admin')
        ->name('tickets.update-status');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/ai-monitor', [AiMonitorController::class, 'index'])->name('ai-monitor.index');
        Route::post('/ai-monitor/reanalyze', [AiMonitorController::class, 'reanalyze'])
            ->middleware('throttle:ticket-reanalyze')
            ->name('ai-monitor.reanalyze');
        Route::post('/ai-monitor/reload', [AiMonitorController::class, 'reloadModel'])
            ->name('ai-monitor.reload');
    });
});
