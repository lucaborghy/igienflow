# igienflow

[![Test](https://github.com/lucaborghy/igienflow/actions/workflows/tests.yml/badge.svg)](https://github.com/lucaborghy/igienflow/actions/workflows/tests.yml)

**Demo online: [igienflow.lucaborghese.it](https://igienflow.lucaborghese.it)** · accessi demo pronti nella pagina di login

Gestionale SaaS multi-tenant per imprese di pulizie da 10 a 50 operatori, progettato e sviluppato da **Luca Borghese** come caso studio.
Trasforma i contratti con i clienti in un calendario di interventi che si aggiorna da solo, tenendo conto di festività, santo patrono e chiusure delle sedi.

> **Progetto dimostrativo.** Non è un servizio commerciale: non ci sono abbonamenti né pagamenti.
> Nella versione online si entra con gli accessi demo (ripristinati ogni notte) oppure registrando un'impresa di prova, che dopo 30 giorni passa in sola lettura e dopo altri 30 viene cancellata.

**Stack**: Laravel 13 · PHP 8.3 · MySQL · spatie/laravel-multitenancy 4 · Blade, Alpine.js e Tailwind CSS (senza Livewire) · Pest 4 · Laravel Pint

## Cosa fa

- **Clienti, sedi e ambienti**: referenti, indirizzi, note di accesso, santo patrono e ambienti da pulire per ogni sede.
- **Contratti**: canone fisso, a ore, a intervento o misto; numerazione automatica; stato (bozza, attivo, sospeso, cessato).
- **Regole di visita**: ricorrenze settimanali (anche a settimane alterne) e mensili (anche l'ultimo giorno del mese), con squadra e operatori.
- **Attività per ambiente** con frequenza: a ogni visita, settimanale, ogni N settimane, mensile, trimestrale, annuale.
- **Generatore degli interventi**: calendario delle prossime 8 settimane, rigenerato a ogni modifica e ogni notte. Festività nazionali (Pasqua calcolata), patrono e chiusure della sede; per ogni contratto si sceglie se saltare, anticipare, posticipare o lavorare comunque.
- **Calendario settimanale** per squadra, operatore o sede, con interventi da verificare e conflitti (operatore assente o impegnato altrove nello stesso orario).
- **Modifiche manuali**: spostare, riassegnare, annullare e ripristinare un intervento; interventi extra. Un intervento modificato a mano è bloccato e il generatore non lo tocca più.
- **Squadre, dipendenti e assenze**; accesso dei dipendenti tramite invito via email.
- **Ruoli**: titolare, capo squadra, operatore. L'operatore vede in dashboard i propri interventi dei prossimi giorni.

## Architettura in breve

- **Un database, `tenant_id` su ogni tabella di dominio.** L'impresa corrente si ricava dall'utente collegato (`IdentifyTenant`), registrato prima del route model binding: un ID di un'altra impresa risponde 404.
- **Quattro livelli di isolamento indipendenti**: scope globale `BelongsToTenant` che rifiuta le query senza impresa corrente; binding dentro l'impresa; `TenantRule::exists()` nella validazione; chiavi esterne composte `(tenant_id, id)` nel database.
- **Chiavi primarie ULID**, non indovinabili.
- **Ricorrenze in formato RRULE**, calcolate senza librerie esterne per le due forme usate.
- **Generatore idempotente**: indice unico `(visit_rule_id, original_date)`; gli interventi modificati a mano (`is_locked`) non vengono rigenerati.
- **Permessi** con le policy di Laravel; inviti con token salvato solo come hash SHA-256, validi 7 giorni e una volta sola; verifica dell'email obbligatoria; messaggi di login e recupero password che non rivelano quali email sono registrate.

Codice principale:

| Percorso | Contenuto |
| --- | --- |
| `app/Tenancy` | Scope dell'impresa, regole di validazione, registrazione e cancellazione di un'impresa |
| `app/Http/Middleware/IdentifyTenant.php` | Impresa corrente, imprese disdette o in sola lettura |
| `app/Models/VisitRule.php` | Ricorrenze RRULE e calcolo delle date |
| `app/Jobs/GenerateContractInterventions.php` | Generatore degli interventi con regole per i festivi |
| `app/Models/Intervention.php` | Interventi e calcolo dei conflitti |
| `app/Models/Holiday.php` | Festività nazionali e calcolo della Pasqua |
| `app/Console/Commands` | Generazione notturna, scadenza delle prove, cancellazione dei dati, ripristino della demo |

## Test

```bash
php artisan test --compact
```

Oltre ai test per funzionalità, ci sono test pensati per proteggere anche il codice futuro:

- **`CrossTenantRoutesTest`**: scorre tutte le rotte registrate e le chiama con gli ID di un'altra impresa; devono rispondere tutte 404.
- **`RolePermissionsTest`**: matrice pagine × ruoli con lo stato atteso per titolare, capo squadra e operatore.
- **`ArchitectureTest`**: ogni modello di dominio deve usare `BelongsToTenant`; niente `dd()`, `dump()` né `env()` fuori dalla configurazione.
- **`QueryPerformanceTest`**: pagine pesanti senza query N+1 (`preventLazyLoading`) e con un numero di query che non cresce con i dati.
- **`InputSecurityTest`** e **`AuthSecurityTest`**: escape dei testi, campi aggiunti a mano, token CSRF, limiti di tentativi, inviti.
- **`InterventionGeneratorTest`**: date fisse con `travelTo` per Pasqua, ricorrenze, regole dei festivi e idempotenza.

## Avvio in locale

Requisiti: PHP 8.3, Composer, Node.js, MySQL 8.

```bash
git clone https://github.com/lucaborghy/igienflow.git && cd igienflow
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# crea i database "igienflow" e "igienflow_test", poi:
php artisan migrate --seed
php artisan serve
```

Il seeder crea l'impresa demo con tre accessi: `demo@igienflow.test` (titolare), `caposquadra@igienflow.test` (capo squadra), `operatore@igienflow.test` (operatore). La password è `DEMO_PASSWORD` nel `.env`.

Comandi pianificati (`php artisan schedule:work` in sviluppo, il cron di Laravel in produzione):

| Comando | Quando | Cosa fa |
| --- | --- | --- |
| `interventions:generate` | 02:30 | Rigenera gli interventi delle prossime 8 settimane |
| `tenants:expire-trials` | 01:00 | Mette in sola lettura le prove scadute |
| `tenants:purge` | 01:15 | Cancella le imprese 30 giorni dopo la fine della prova |
| `demo:reset` | 03:00 | Ripristina l'impresa demo condivisa (solo con `DEMO_MODE=true`) |

## Licenza

Codice pubblicato per consultazione: tutti i diritti riservati. Vedi [LICENSE](LICENSE).
