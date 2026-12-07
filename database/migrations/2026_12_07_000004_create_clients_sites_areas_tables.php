<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anagrafiche: clienti → referenti, sedi → ambienti, chiusure delle sedi.
 *
 * Convenzione per tutte le tabelle di dominio:
 * - id ULID + tenant_id con FK su tenants (cascade alla cancellazione del tenant);
 * - unique(tenant_id, id) per poter usare chiavi esterne COMPOSTE (tenant_id, xxx_id):
 *   il database stesso impedisce di collegare record di imprese diverse.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('type', 20)->default('company'); // company | condominium | public_body | private
            $table->string('name');                         // ragione sociale o nome condominio
            $table->string('vat_number', 20)->nullable();
            $table->string('tax_code', 20)->nullable();
            $table->string('sdi_code', 7)->nullable();      // codice destinatario fattura elettronica
            $table->string('pec')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('billing_address')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_postal_code', 10)->nullable();
            $table->string('billing_province', 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'name']);
        });

        Schema::create('client_contacts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('client_id');
            $table->string('name');
            $table->string('role')->nullable();             // amministratore, facility manager, ...
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'client_id'])
                ->references(['tenant_id', 'id'])->on('clients')->cascadeOnDelete();
        });

        Schema::create('sites', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('client_id');
            $table->string('name');                         // es. "Sede centrale", "Condominio via Roma 12"
            $table->string('address');
            $table->string('city');
            $table->string('postal_code', 10)->nullable();
            $table->string('province', 2)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->char('patron_day', 5)->nullable();      // santo patrono del comune, formato MM-DD
            $table->text('access_notes')->nullable();       // citofono, allarme, parcheggio
            $table->text('keys_notes')->nullable();         // chi ha le chiavi, dove sono
            $table->time('access_from')->nullable();        // fascia oraria consentita
            $table->time('access_to')->nullable();
            $table->string('status', 20)->default('active'); // active | archived
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'status']);
            $table->foreign(['tenant_id', 'client_id'])
                ->references(['tenant_id', 'id'])->on('clients')->restrictOnDelete();
        });

        Schema::create('areas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('site_id');
            $table->string('name');                         // es. "Bagni piano terra"
            $table->string('type', 30)->nullable();         // office | bathroom | kitchen | stairs | warehouse | outdoor | other
            $table->string('floor', 20)->nullable();
            $table->decimal('square_meters', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'site_id'])
                ->references(['tenant_id', 'id'])->on('sites')->cascadeOnDelete();
        });

        Schema::create('site_closures', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('site_id');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason')->nullable();           // ferie di agosto, ponte, lavori
            $table->timestamps();

            $table->foreign(['tenant_id', 'site_id'])
                ->references(['tenant_id', 'id'])->on('sites')->cascadeOnDelete();
            $table->index(['tenant_id', 'site_id', 'starts_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_closures');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('sites');
        Schema::dropIfExists('client_contacts');
        Schema::dropIfExists('clients');
    }
};
