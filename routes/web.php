<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\ClientContactController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified', 'tenant'])->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');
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
});

require __DIR__.'/auth.php';
