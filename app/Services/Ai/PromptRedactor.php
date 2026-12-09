<?php

namespace App\Services\Ai;

use App\Models\Ticket;

/**
 * Data minimisation for prompts (PRD §6.4): email addresses become [email]
 * and the customer's name becomes "the customer".
 */
class PromptRedactor
{
    /**
     * The ticket as the AI sees it: subject and description, redacted.
     */
    public function ticketText(Ticket $ticket): string
    {
        return $this->redact("Subject: {$ticket->subject}\n\n{$ticket->description}", $ticket);
    }

    public function redact(string $text, Ticket $ticket): string
    {
        $text = (string) preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email]', $text);

        $name = trim((string) $ticket->customer?->name);

        if ($name !== '') {
            $text = (string) preg_replace('/\b'.preg_quote($name, '/').'\b/iu', 'the customer', $text);

            // The first name on its own, only when capitalised, so a customer
            // called "Will" doesn't turn "I will" into "I the customer".
            $first = strtok($name, ' ');
            if ($first !== false && mb_strlen($first) >= 3 && $first !== $name) {
                $text = (string) preg_replace('/\b'.preg_quote($first, '/').'\b/u', 'the customer', $text);
            }
        }

        return $text;
    }
}
