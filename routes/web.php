<?php

use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AiUsageLogController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Agent\DashboardController as AgentDashboardController;
use App\Http\Controllers\Agent\ReplyDraftController;
use App\Http\Controllers\Agent\TicketCommentController as AgentTicketCommentController;
use App\Http\Controllers\Agent\TicketController as AgentTicketController;
use App\Http\Controllers\Agent\TriageController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Customer\TicketCommentController;
use App\Http\Controllers\Customer\TicketController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpCentreController;
use App\Http\Controllers\Kb\ArticleController as KbArticleController;
use App\Http\Controllers\NotificationController;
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
| Every page in PRD §10, each behind its role middleware.
*/

// Help centre (FR-51): public, so guests can read published articles.
Route::get('/help', [HelpCentreController::class, 'index'])->name('help.index');
Route::get('/help/{slug}', [HelpCentreController::class, 'show'])->name('help.show');

Route::middleware(['auth', 'verified'])->group(function () {
    // Sends agents and admins to their own home page.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Account (starter)
    Route::get('/account/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/account/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/account/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/account/security', [SecurityController::class, 'show'])->name('security.show');

    // Notifications for every role (FR-60, FR-61)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');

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
    Route::middleware('role:agent')->group(function () {
        Route::get('/agent', AgentDashboardController::class)->name('agent.dashboard');
    });

    Route::middleware('role:agent,admin')->group(function () {
        // Ticket queue and workspace (FR-20–23)
        Route::prefix('agent/tickets')->name('agent.tickets.')->controller(AgentTicketController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{ticket}', 'show')->name('show');
            Route::patch('/{ticket}', 'update')->name('update');
            Route::delete('/{ticket}', 'destroy')->name('destroy');
            Route::post('/{ticket}/comments', [AgentTicketCommentController::class, 'store'])->name('comments.store');
            Route::post('/{ticket}/triage', [TriageController::class, 'retry'])->name('triage.retry');
            // AI reply drafts (FR-40), at most 10 a minute per agent (§6.4)
            Route::post('/{ticket}/drafts', [ReplyDraftController::class, 'store'])->middleware('throttle:ai-drafts')->name('drafts.store');
        });

        // AI triage review (FR-31)
        Route::post('/agent/triage/{suggestion}/accept', [TriageController::class, 'accept'])->name('agent.triage.accept');
        Route::post('/agent/triage/{suggestion}/dismiss', [TriageController::class, 'dismiss'])->name('agent.triage.dismiss');

        // AI reply draft review (FR-43, FR-44)
        Route::prefix('agent/drafts/{suggestion}')->name('agent.drafts.')->controller(ReplyDraftController::class)->group(function () {
            Route::post('/approve', 'approve')->name('approve');
            Route::post('/discard', 'discard')->name('discard');
            Route::post('/regenerate', 'regenerate')->middleware('throttle:ai-drafts')->name('regenerate');
        });

        // Knowledge base (FR-50). Publish, archive and delete: admins (§11).
        Route::prefix('kb')->name('kb.')->controller(KbArticleController::class)->whereNumber('article')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/preview', 'preview')->name('preview');
            Route::get('/{article}/edit', 'edit')->name('edit');
            Route::patch('/{article}', 'update')->name('update');
            Route::delete('/{article}', 'destroy')->name('destroy');
            Route::post('/{article}/archive', 'archive')->name('archive');
        });
    });

    // Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        // Analytics (FR-70–74), AI usage log (FR-45), activity log (FR-62)
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
        Route::get('/ai-logs', [AiUsageLogController::class, 'index'])->name('ai-logs.index');
        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');

        // User management (FR-04)
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');

        // Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });
});

require __DIR__.'/auth.php';
