<?php

use App\Enums\KbArticleStatus;
use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;

test('enum values match PRD §9.3', function () {
    expect(array_column(Role::cases(), 'value'))->toBe(['customer', 'agent', 'admin'])
        ->and(array_column(TicketStatus::cases(), 'value'))
        ->toBe(['open', 'in_progress', 'waiting_on_customer', 'resolved', 'closed'])
        ->and(array_column(TicketPriority::cases(), 'value'))->toBe(['low', 'medium', 'high', 'urgent']);
});

test('enums have human-readable labels for the UI', function () {
    expect(Role::Customer->label())->toBe('Customer')
        ->and(Role::Agent->label())->toBe('Support Agent')
        ->and(Role::Admin->label())->toBe('Admin')
        ->and(TicketPriority::Urgent->label())->toBe('Urgent')
        ->and(KbArticleStatus::Published->label())->toBe('Published');
});

test('only agents and admins are staff', function () {
    expect(Role::Customer->isStaff())->toBeFalse()
        ->and(Role::Agent->isStaff())->toBeTrue()
        ->and(Role::Admin->isStaff())->toBeTrue();
});

test('resolved and closed tickets are not active', function () {
    expect(TicketStatus::active())
        ->toBe([TicketStatus::Open, TicketStatus::InProgress, TicketStatus::WaitingOnCustomer])
        ->and(TicketStatus::Closed->label())->toBe('Closed')
        ->and(TicketStatus::WaitingOnCustomer->label())->toBe('Waiting on customer');
});
