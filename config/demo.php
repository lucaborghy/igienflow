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

    // Titolare del trattamento indicato nell'informativa privacy.
    'privacy_controller' => env('PRIVACY_CONTROLLER_NAME'),
    'privacy_email' => env('PRIVACY_CONTACT_EMAIL'),
    'privacy_hosting' => env('PRIVACY_HOSTING_PROVIDER'),

];
