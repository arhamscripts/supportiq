<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory()->agent(),
            'action' => 'status_changed',
            'old_values' => ['status' => 'open'],
            'new_values' => ['status' => 'in_progress'],
        ];
    }
}
