<?php

namespace App\Enums;

/**
 * Esito di un'iscrizione a una lista Brevo.
 */
enum BrevoSubscription: string
{
    // Contatto nuovo: Brevo ha inviato l'email di conferma (doppio opt-in).
    case ConfirmationSent = 'confirmation_sent';

    // Contatto già presente su Brevo e non disiscritto: aggiunto subito alla lista.
    case AddedExisting = 'added_existing';

    // Brevo non ha accettato la richiesta: il motivo è nei log.
    case Failed = 'failed';

    public function succeeded(): bool
    {
        return $this !== self::Failed;
    }
}
