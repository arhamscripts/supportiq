<?php

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Collection;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function assignableStaff(): Collection
    {
        return User::query()
            ->staff()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);
    }
}
