<?php

use App\Models\Holiday;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\BelongsToTenant;

/*
 * Regole di architettura che valgono anche per il codice futuro.
 */

// Ogni nuovo modello di dominio deve filtrare i dati per impresa. Le eccezioni sono le tabelle
// centrali: imprese, utenti (il login avviene prima di conoscere l'impresa) e festività nazionali.
arch('domain models are scoped to the company')
    ->expect('App\Models')
    ->toUseTrait(BelongsToTenant::class)
    ->ignoring([Tenant::class, User::class, Holiday::class]);

arch('no debugging calls are left in the code')
    ->expect(['dd', 'ddd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

// env() funziona solo nei file di configurazione: con la cache di produzione restituisce null.
arch('env is read only in the configuration')
    ->expect('env')
    ->not->toBeUsed();
