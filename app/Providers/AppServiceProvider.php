<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Ai\LlmClient;
use App\Services\Ai\LlmClientInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // PRD §6.1: services depend on the provider-agnostic interface.
        $this->app->bind(LlmClientInterface::class, LlmClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Inertia props: single resources without the extra "data" key.
        // Paginated collections keep data/links/meta.
        JsonResource::withoutWrapping();

        $this->defineGates();
        $this->defineRateLimits();
    }

    /**
     * §6.4: at most 10 AI draft requests per agent per minute. Answered with
     * a form error on the draft panel rather than a bare 429 page.
     */
    private function defineRateLimits(): void
    {
        RateLimiter::for('ai-drafts', fn (Request $request) => Limit::perMinute((int) config('supportiq.ai.reply.requests_per_minute'))
            ->by((string) ($request->user()?->id ?? $request->ip()))
            ->response(fn () => back()->withErrors([
                'draft' => 'You have asked for too many AI drafts. Wait a minute and try again.',
            ])));
    }

    /**
     * Admin-only areas that are not tied to a single model (PRD §11).
     * Model actions use the policies in app/Policies (auto-discovered).
     */
    private function defineGates(): void
    {
        Gate::define('viewAnalytics', fn (User $user) => $user->isAdmin());
        Gate::define('viewAiUsageLogs', fn (User $user) => $user->isAdmin());
        Gate::define('viewActivityLog', fn (User $user) => $user->isAdmin());
    }
}
