<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * User management (PRD §10 page 14, FR-04).
 */
class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $this->users->filters($request->query());

        return Inertia::render('Admin/Users/Index', [
            'users' => UserResource::collection($this->users->paginate($filters)),
            'filters' => [
                'q' => $filters['search'] ?? '',
                'role' => $filters['role']->value ?? '',
                'status' => match ($filters['active']) {
                    true => 'active',
                    false => 'inactive',
                    null => '',
                },
            ],
            'roles' => Role::options(),
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $role = $request->role();
        $released = $this->users->changeRole($user, $role);

        return back()->with('success', "{$user->name} is now {$this->article($role->label())} {$role->label()}.".$this->releasedNote($released));
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        $released = $this->users->deactivate($user);

        return back()->with('success', "{$user->name} was deactivated.".$this->releasedNote($released));
    }

    public function activate(User $user): RedirectResponse
    {
        $this->authorize('activate', $user);

        $this->users->activate($user);

        return back()->with('success', "{$user->name} was reactivated.");
    }

    private function releasedNote(int $count): string
    {
        return $count > 0
            ? ' '.$count.' open '.Str::plural('ticket', $count).' went back to the queue.'
            : '';
    }

    private function article(string $word): string
    {
        return in_array(mb_strtolower($word[0]), ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a';
    }
}
