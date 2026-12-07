<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Festività nazionali condivise da tutti i tenant (tabella centrale, senza tenant_id).
 * Popolata ogni anno da un comando (Pasquetta calcolata con easter_date()).
 * Il santo patrono sta sulla sede (sites.patron_day), le chiusure in site_closures.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
