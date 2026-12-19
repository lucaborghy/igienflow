<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ClientContactController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractStatusController;
use App\Http\Controllers\ContractTaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeAccessController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeInvitationController;
use App\Http\Controllers\EmployeeUnavailabilityController;
use App\Http\Controllers\InterventionCancellationController;
use App\Http\Controllers\InterventionController;
use App\Http\Controllers\InterventionResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TemplateDownloadController;
use App\Http\Controllers\VisitRuleController;
use App\Http\Controllers\WaitlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Informativa privacy e note sulla versione dimostrativa.
Route::view('privacy', 'privacy')->name('privacy');

// Richiesta di ricontatto per uno sviluppo su misura (Brevo, doppio opt-in): 5 tentativi ogni 10 minuti per IP.
Route::post('su-misura', WaitlistController::class)->middleware('throttle:5,10')->name('waitlist.store');

// Modello Excel gratuito: pagina di iscrizione (Brevo, doppio opt-in) e pagina del download dopo la conferma.
Route::get('modello-calendario', [TemplateDownloadController::class, 'show'])->name('template.show');
Route::post('modello-calendario', [TemplateDownloadController::class, 'store'])->middleware('throttle:5,10')->name('template.store');
Route::get('modello-calendario/grazie', [TemplateDownloadController::class, 'thanks'])->name('template.thanks');

Route::middleware(['auth', 'verified', 'tenant'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('activities', ActivityController::class)->except(['show', 'destroy']);

    // Anagrafiche: clienti → referenti e sedi → ambienti.
    // shallow(): create/store restano annidati, le altre azioni usano solo l'ID del figlio.
    Route::resource('clients', ClientController::class)->except(['destroy']);
    Route::resource('clients.contacts', ClientContactController::class)->only(['store', 'edit', 'update', 'destroy'])->shallow();
    Route::resource('clients.sites', SiteController::class)->only(['create', 'store', 'show', 'edit', 'update'])->shallow();
    Route::resource('sites.areas', AreaController::class)->only(['store', 'edit', 'update', 'destroy'])->shallow();

    // Dipendenti, indisponibilità, inviti e accessi; squadre.
    Route::resource('employees', EmployeeController::class)->except(['destroy']);
    Route::post('employees/{employee}/unavailabilities', [EmployeeUnavailabilityController::class, 'store'])->name('employees.unavailabilities.store');
    Route::delete('unavailabilities/{unavailability}', [EmployeeUnavailabilityController::class, 'destroy'])->name('unavailabilities.destroy');
    Route::post('employees/{employee}/invitation', [EmployeeInvitationController::class, 'store'])->name('employees.invitation.store');
    Route::delete('employees/{employee}/invitation', [EmployeeInvitationController::class, 'destroy'])->name('employees.invitation.destroy');
    Route::put('employees/{employee}/access', [EmployeeAccessController::class, 'update'])->name('employees.access.update');
    Route::resource('teams', TeamController::class)->except(['show', 'destroy']);

    // Contratti: condizioni, stato, regole di visita (quando si va) e attività per ambiente (cosa si fa).
    Route::resource('contracts', ContractController::class);
    Route::put('contracts/{contract}/status', ContractStatusController::class)->name('contracts.status.update');
    Route::resource('contracts.visit-rules', VisitRuleController::class)
        ->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->parameters(['visit-rules' => 'visitRule'])
        ->shallow();
    Route::resource('contracts.tasks', ContractTaskController::class)->only(['store', 'edit', 'update', 'destroy'])->shallow();

    // Calendario settimanale, interventi (modifiche manuali ed extra), annullo e ripristino.
    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::resource('interventions', InterventionController::class)->except(['index']);
    Route::post('interventions/{intervention}/cancellation', [InterventionCancellationController::class, 'store'])->name('interventions.cancellation.store');
    Route::delete('interventions/{intervention}/cancellation', [InterventionCancellationController::class, 'destroy'])->name('interventions.cancellation.destroy');
    Route::post('interventions/{intervention}/reset', InterventionResetController::class)->name('interventions.reset');
});

// Pagina pubblica dell'invito: il dipendente sceglie la password e crea il suo account.
Route::middleware(['guest', 'throttle:20,1'])->group(function () {
    Route::get('invito/{token}', [AcceptInvitationController::class, 'show'])->name('invitations.accept');
    Route::post('invito/{token}', [AcceptInvitationController::class, 'store'])->name('invitations.accept.store');
});

require __DIR__.'/auth.php';
