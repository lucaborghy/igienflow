<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabella centrale delle imprese (tenant). Nessun tenant_id: è la radice.
 * Le colonne stripe_* servono a Laravel Cashier con Tenant come modello Billable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');                       // ragione sociale
            $table->string('vat_number', 20)->nullable(); // P.IVA
            $table->string('tax_code', 20)->nullable();   // codice fiscale
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('province', 2)->nullable();
            $table->string('status', 20)->default('trial'); // trial | active | read_only | cancelled
            $table->json('settings')->nullable();           // preferenze: orizzonte generazione, logo, ecc.

            // Laravel Cashier (Stripe)
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            $table->timestamp('read_only_since')->nullable();
            $table->timestamp('scheduled_deletion_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
