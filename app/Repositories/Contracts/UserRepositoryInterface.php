<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    /**
     * Active agents and admins, for assignee pickers.
     *
     * @return Collection<int, User>
     */
    public function assignableStaff(): Collection;
}
