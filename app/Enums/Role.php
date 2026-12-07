<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Role: string
{
    use HasOptions;

    case Customer = 'customer';
    case Agent = 'agent';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Agent => 'Support Agent',
            self::Admin => 'Admin',
        };
    }

    /**
     * Agents and admins work the helpdesk; customers only see their own tickets.
     */
    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }
}
