<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Customer\TicketCommentController;
use App\Http\Controllers\Customer\TicketController;
use App\Http\Controllers\DashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

/*
| Route skeleton for every page in PRD §10, each behind its role middleware.
| `Route::inertia(..., 'Placeholder', ...)` entries are replaced by real
| controllers in the phase named in their props (see docs/ROADMAP.md).
*/
$placeholder = fn (string $title, int $phase) => ['title' => $title, 'phase' => $phase];

Route::middleware(['auth', 'verified'])->group(function () use ($placeholder) {
    // Sends agents and admins to their own home page.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Account (starter)
    Route::get('/account/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/account/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/account/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/account/security', [SecurityController::class, 'show'])->name('security.show');

    Route::inertia('/notifications', 'Placeholder', $placeholder('Notifications', 3))->name('notifications.index');

    // Attachment downloads for every role; AttachmentPolicy decides (NFR-04).
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

    // Customer (FR-10–14)
    Route::middleware('role:customer')->prefix('tickets')->name('tickets.')->controller(TicketController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{ticket}', 'show')->name('show');
        Route::post('/{ticket}/close', 'close')->name('close');
        Route::post('/{ticket}/reopen', 'reopen')->name('reopen');
        Route::post('/{ticket}/comments', [TicketCommentController::class, 'store'])->name('comments.store');
    });

    // Agent desk
    Route::middleware('role:agent')->group(function () use ($placeholder) {
        Route::inertia('/agent', 'Placeholder', $placeholder('Agent dashboard', 3))->name('agent.dashboard');
    });

    Route::middleware('role:agent,admin')->group(function () use ($placeholder) {
        Route::inertia('/agent/tickets', 'Placeholder', $placeholder('Ticket queue', 3))->name('agent.tickets.index');
        Route::inertia('/kb', 'Placeholder', $placeholder('Knowledge base', 4))->name('kb.index');
    });

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () use ($placeholder) {
        Route::inertia('/analytics', 'Placeholder', $placeholder('Analytics', 7))->name('analytics');
        Route::inertia('/users', 'Placeholder', $placeholder('Users', 3))->name('users.index');
        Route::inertia('/categories', 'Placeholder', $placeholder('Categories', 3))->name('categories.index');
        Route::inertia('/ai-logs', 'Placeholder', $placeholder('AI usage log', 7))->name('ai-logs.index');
        Route::inertia('/activity', 'Placeholder', $placeholder('Activity log', 7))->name('activity.index');
    });
});

require __DIR__.'/auth.php';
