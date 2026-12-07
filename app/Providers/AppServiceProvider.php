<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
