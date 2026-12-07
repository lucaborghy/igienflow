<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contratti (uno per sede, versionati), regole di visita ("quando si va")
 * e attività per ambiente ("cosa si fa").
 *
 * Nota sulle FK composte facoltative: con ON DELETE SET NULL MySQL azzererebbe anche
 * tenant_id, quindi qui si usa RESTRICT. Dove serve SET NULL si usa una FK sulla sola colonna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('site_id');                               // il cliente si ricava dalla sede
            $table->string('number', 30);                          // numero contratto dell'impresa
            $table->unsignedSmallInteger('version')->default(1);
            $table->ulid('previous_contract_id')->nullable();      // versione precedente
            $table->string('status', 20)->default('draft');        // draft | active | suspended | terminated

            // Condizioni economiche
            $table->string('billing_mode', 20);                    // fixed | hourly | per_visit | mixed
            $table->decimal('monthly_fee', 10, 2)->nullable();     // canone mensile
            $table->decimal('hourly_rate', 8, 2)->nullable();      // tariffa oraria
            $table->decimal('visit_price', 8, 2)->nullable();      // prezzo a intervento

            // Validità
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->date('effective_from');                        // decorrenza di questa versione
            $table->boolean('auto_renew')->default(true);
            $table->unsignedSmallInteger('notice_days')->nullable(); // preavviso di disdetta

            $table->string('holiday_policy', 20)->default('skip'); // skip | anticipate | postpone | work
            $table->text('notes')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'number', 'version']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'site_id', 'status']);
            $table->foreign(['tenant_id', 'site_id'])
                ->references(['tenant_id', 'id'])->on('sites')->restrictOnDelete();
            $table->foreign(['tenant_id', 'previous_contract_id'])
                ->references(['tenant_id', 'id'])->on('contracts')->restrictOnDelete();
        });

        Schema::create('visit_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('contract_id');
            $table->string('name')->nullable();                    // es. "Pulizia serale"
            $table->string('rrule');                               // RFC 5545, es. FREQ=WEEKLY;BYDAY=MO,WE,FR
            $table->date('starts_on');                             // DTSTART della ricorrenza
            $table->date('ends_on')->nullable();
            $table->time('start_time');
            $table->unsignedSmallInteger('duration_minutes');
            $table->ulid('default_team_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'contract_id'])
                ->references(['tenant_id', 'id'])->on('contracts')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'default_team_id'])
                ->references(['tenant_id', 'id'])->on('teams')->restrictOnDelete();
        });

        // Operatori predefiniti di una regola (in alternativa o in aggiunta alla squadra)
        Schema::create('visit_rule_employees', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('visit_rule_id');
            $table->ulid('employee_id');

            $table->primary(['visit_rule_id', 'employee_id']);
            $table->foreign(['tenant_id', 'visit_rule_id'])
                ->references(['tenant_id', 'id'])->on('visit_rules')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'employee_id'])
                ->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
        });

        Schema::create('contract_tasks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('contract_id');
            $table->ulid('area_id')->nullable();                   // null = intera sede
            $table->ulid('activity_id');
            $table->ulid('visit_rule_id')->nullable();             // lega l'attività a una regola precisa

            // Frequenza: every_visit | weekly | every_n_weeks | monthly | quarterly | yearly
            $table->string('frequency', 20)->default('every_visit');
            $table->unsignedTinyInteger('frequency_interval')->default(1); // N per every_n_weeks
            $table->unsignedTinyInteger('preferred_weekday')->nullable();  // 1 = lunedì ... 7 = domenica (ISO)
            $table->unsignedTinyInteger('preferred_month')->nullable();    // per quarterly / yearly

            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'contract_id'])
                ->references(['tenant_id', 'id'])->on('contracts')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'area_id'])
                ->references(['tenant_id', 'id'])->on('areas')->restrictOnDelete();
            $table->foreign(['tenant_id', 'activity_id'])
                ->references(['tenant_id', 'id'])->on('activities')->restrictOnDelete();
            $table->foreign(['tenant_id', 'visit_rule_id'])
                ->references(['tenant_id', 'id'])->on('visit_rules')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_tasks');
        Schema::dropIfExists('visit_rule_employees');
        Schema::dropIfExists('visit_rules');
        Schema::dropIfExists('contracts');
    }
};
