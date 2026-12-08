<?php

namespace App\Policies;

use App\Enums\KbArticleStatus;
use App\Models\KbArticle;
use App\Models\User;

/**
 * PRD §11: anyone (guests included) reads published articles; agents and
 * admins write; only admins publish, archive or delete.
 * Team decision (8 Dec 2026): §11 wins over FR-50's "agents publish/archive".
 */
class KbArticlePolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, KbArticle $article): bool
    {
        return $article->status === KbArticleStatus::Published
            || ($user?->isStaff() ?? false);
    }

    /**
     * Staff list including drafts and archived articles (page /kb).
     */
    public function manage(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, KbArticle $article): bool
    {
        return $user->isStaff();
    }

    /**
     * No article yet when an admin creates and publishes in one step.
     */
    public function publish(User $user, ?KbArticle $article = null): bool
    {
        return $user->isAdmin();
    }

    public function archive(User $user, KbArticle $article): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, KbArticle $article): bool
    {
        return $user->isAdmin();
    }
}
