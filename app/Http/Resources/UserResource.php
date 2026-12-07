<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row in the user management table (FR-04).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => ['value' => $this->role->value, 'label' => $this->role->label()],
            'is_active' => $this->is_active,
            'tickets_count' => $this->whenCounted('tickets'),
            'open_assigned_count' => $this->whenCounted('open_assigned_count'),
            'created_at' => $this->created_at?->toIso8601String(),
            'can' => [
                'change_role' => $viewer->can('changeRole', $this->resource),
                'deactivate' => $viewer->can('deactivate', $this->resource),
                'activate' => $viewer->can('activate', $this->resource),
            ],
        ];
    }
}
