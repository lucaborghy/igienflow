<?php

/*
|--------------------------------------------------------------------------
| Versione dimostrativa
|--------------------------------------------------------------------------
|
| igienflow pubblicato come caso studio: chiunque può registrare un'impresa di prova
| (30 giorni, poi sola lettura e cancellazione automatica) oppure entrare negli
| accessi demo condivisi, ripristinati ogni notte.
|
*/

return [

    // Attiva avvisi, accessi demo nella pagina di login e ripristino notturno.
    'enabled' => (bool) env('DEMO_MODE', false),

    // Password degli accessi demo condivisi: è pubblica, viene mostrata nella pagina di login.
    'password' => env('DEMO_PASSWORD', 'igienflow-demo'),

    // Accessi demo creati dal DemoSeeder (email => ruolo mostrato nella pagina di login).
    'accounts' => [
        'demo@igienflow.test' => 'Titolare',
        'caposquadra@igienflow.test' => 'Capo squadra',
        'operatore@igienflow.test' => 'Operatore',
    ],

    // Giorni di sola lettura dopo la fine della prova, prima della cancellazione dei dati.
    'retention_days' => 30,

    // Inviti email al giorno per impresa: impedisce di usare l'app per mandare email a raffica.
    'invitations_per_day' => 20,

    // Collegamenti mostrati nel sito pubblico.
    'repository_url' => env('DEMO_REPOSITORY_URL'),
    'case_study_url' => env('DEMO_CASE_STUDY_URL'),

    // Richieste di sviluppo su misura: iscrizione dalla home a una lista Brevo con doppio opt-in.
    // Si attiva solo quando chiave API, lista e modello di conferma sono configurati.
    'waitlist' => [
        'enabled' => filled(env('BREVO_API_KEY')) && filled(env('BREVO_WAITLIST_LIST_ID')) && filled(env('BREVO_WAITLIST_DOI_TEMPLATE_ID')),
        'list_id' => (int) env('BREVO_WAITLIST_LIST_ID'),
        'doi_template_id' => (int) env('BREVO_WAITLIST_DOI_TEMPLATE_ID'),
        // Pagina su cui atterra chi clicca il link di conferma (se vuoto, la home).
        'redirect_url' => env('BREVO_WAITLIST_REDIRECT_URL'),
        // Valore dell'attributo FONTE su Brevo.
        'source' => 'igienflow-su-misura',
        // Cambiala ogni volta che modifichi il testo della casella di consenso, e conserva ogni versione.
        'consent_version' => '2026-12-19',
        // Salva l'IP del visitatore nell'attributo IP_ISCRIZIONE.
        'save_ip' => true,
        // Trappola temporale: secondi minimi tra la comparsa del modulo e l'invio, e scadenza del modulo.
        'min_seconds' => 3,
        'max_seconds' => 6 * 3600,
    ],

    // Pagina per scaricare il modello Excel gratuito: l'email va su una lista Brevo con doppio opt-in,
    // chi conferma atterra sulla pagina con il file. Si attiva quando chiave API, lista e modello sono configurati.
    'template_list' => [
        'enabled' => filled(env('BREVO_API_KEY')) && filled(env('BREVO_TEMPLATE_LIST_ID')) && filled(env('BREVO_TEMPLATE_DOI_TEMPLATE_ID')),
        'list_id' => (int) env('BREVO_TEMPLATE_LIST_ID'),
        'doi_template_id' => (int) env('BREVO_TEMPLATE_DOI_TEMPLATE_ID'),
        'source' => 'igienflow-modello-excel',
        // Cambiala ogni volta che modifichi il testo della casella di consenso, e conserva ogni versione.
        'consent_version' => '2026-12-19',
        'save_ip' => true,
        'min_seconds' => 3,
        'max_seconds' => 6 * 3600,
        // File scaricabile, dentro public/.
        'file' => 'downloads/modello-calendario-interventi-pulizie.xlsx',
    ],

    // Lista Brevo per chi si registra alla prova e spunta la casella facoltativa di consenso
    // (doppio opt-in). Si attiva quando la chiave API di Brevo è configurata.
    'trial_list' => [
        'enabled' => filled(env('BREVO_API_KEY')) && filled(env('BREVO_TRIAL_LIST_ID', 8)) && filled(env('BREVO_TRIAL_DOI_TEMPLATE_ID', 8)),
        'list_id' => (int) env('BREVO_TRIAL_LIST_ID', 8),
        'doi_template_id' => (int) env('BREVO_TRIAL_DOI_TEMPLATE_ID', 8),
        // Pagina su cui atterra chi clicca il link di conferma (se vuoto, la home).
        'redirect_url' => env('BREVO_TRIAL_REDIRECT_URL'),
        'source' => 'igienflow-registrazione',
        // Cambiala ogni volta che modifichi il testo della casella di consenso, e conserva ogni versione.
        'consent_version' => '2026-12-19',
        'save_ip' => true,
    ],

    // Titolare del trattamento indicato nell'informativa privacy.
    'privacy_controller' => env('PRIVACY_CONTROLLER_NAME'),
    'privacy_email' => env('PRIVACY_CONTACT_EMAIL'),
    'privacy_hosting' => env('PRIVACY_HOSTING_PROVIDER'),

];
