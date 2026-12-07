<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for ticket notifications (FR-60): stored for the bell and sent by
 * mail, queued so a slow mail server never delays the request.
 */
abstract class TicketNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public ?User $actor = null,
    ) {
        $this->afterCommit();
    }

    /**
     * The one-line summary shown in the bell and used as the mail's lead.
     */
    abstract protected function message(User $notifiable): string;

    /**
     * Extra mail paragraph, e.g. the reply text.
     */
    protected function detail(User $notifiable): ?string
    {
        return null;
    }

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'reference' => $this->ticket->reference,
            'subject' => $this->ticket->subject,
            'message' => $this->message($notifiable),
            'actor' => $this->actor?->name,
            // Relative, so links keep working if APP_URL changes.
            'url' => $this->path($notifiable),
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("[{$this->ticket->reference}] {$this->ticket->subject}")
            ->greeting("Hi {$notifiable->name},")
            ->line($this->message($notifiable));

        if (($detail = $this->detail($notifiable)) !== null) {
            $mail->line($detail);
        }

        return $mail->action('View ticket', url($this->path($notifiable)));
    }

    /**
     * Staff open the workspace; customers open their own ticket page.
     */
    protected function path(User $notifiable): string
    {
        return $notifiable->isStaff()
            ? route('agent.tickets.show', $this->ticket, absolute: false)
            : route('tickets.show', $this->ticket, absolute: false);
    }

    protected function actorName(string $fallback = 'Someone'): string
    {
        return $this->actor->name ?? $fallback;
    }
}
