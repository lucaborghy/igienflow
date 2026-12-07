<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email di invito per un dipendente. Il token in chiaro esiste solo qui, nel link.
 */
class EmployeeInvitation extends Notification
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
        public string $token,
        public string $companyName,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':company ti ha invitato su :app', ['company' => $this->companyName, 'app' => config('app.name')]))
            ->greeting(__('Ciao!'))
            ->line(__(':company ti ha dato accesso a :app, il gestionale che usa per organizzare il lavoro.', ['company' => $this->companyName, 'app' => config('app.name')]))
            ->line(__('Clicca sul pulsante per scegliere la tua password e accedere.'))
            ->action(__('Accetta l\'invito'), route('invitations.accept', $this->token))
            ->line(__('Il link è valido fino al :date. Se non aspettavi questo invito, puoi ignorare l\'email.', [
                'date' => $this->invitation->expires_at->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            ]));
    }
}
