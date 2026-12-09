<?php

namespace App\Providers;

use App\Repositories\Contracts\ActivityLogRepositoryInterface;
use App\Repositories\Contracts\AiSuggestionRepositoryInterface;
use App\Repositories\Contracts\AiUsageLogRepositoryInterface;
use App\Repositories\Contracts\AnalyticsRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\KnowledgeBaseRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\TicketRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\EloquentActivityLogRepository;
use App\Repositories\Eloquent\EloquentAiSuggestionRepository;
use App\Repositories\Eloquent\EloquentAiUsageLogRepository;
use App\Repositories\Eloquent\EloquentAnalyticsRepository;
use App\Repositories\Eloquent\EloquentCategoryRepository;
use App\Repositories\Eloquent\EloquentKnowledgeBaseRepository;
use App\Repositories\Eloquent\EloquentNotificationRepository;
use App\Repositories\Eloquent\EloquentTicketRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Binds repository interfaces to their Eloquent implementations (PRD §12.3).
 * Services depend on the interfaces only.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TicketRepositoryInterface::class => EloquentTicketRepository::class,
        CategoryRepositoryInterface::class => EloquentCategoryRepository::class,
        UserRepositoryInterface::class => EloquentUserRepository::class,
        ActivityLogRepositoryInterface::class => EloquentActivityLogRepository::class,
        NotificationRepositoryInterface::class => EloquentNotificationRepository::class,
        KnowledgeBaseRepositoryInterface::class => EloquentKnowledgeBaseRepository::class,
        AiSuggestionRepositoryInterface::class => EloquentAiSuggestionRepository::class,
        AiUsageLogRepositoryInterface::class => EloquentAiUsageLogRepository::class,
        AnalyticsRepositoryInterface::class => EloquentAnalyticsRepository::class,
    ];
}
