<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interventi generati (o creati a mano come extra), operatori assegnati
 * e copia delle attività dovute in ogni visita.
 * I campi actual_* e completed_at restano vuoti fino alla fase 2 (consuntivo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interventions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('site_id');
            $table->ulid('contract_id')->nullable();               // null per extra fuori contratto
            $table->ulid('visit_rule_id')->nullable();             // null per extra e interventi manuali

            $table->string('type', 20)->default('regular');        // regular | extra
            $table->string('status', 20)->default('planned');      // planned | needs_review | cancelled | done

            $table->date('original_date')->nullable();             // data calcolata dalla RRULE, non cambia mai
            $table->dateTime('planned_start');                     // data e ora effettivamente pianificate
            $table->unsignedSmallInteger('planned_minutes');
            $table->boolean('holiday_adjusted')->default(false);   // spostato dalla regola festivi
            $table->boolean('is_locked')->default(false);          // modificato a mano: il generatore non lo tocca

            $table->ulid('team_id')->nullable();
            $table->decimal('extra_price', 10, 2)->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->text('notes')->nullable();

            // Fase 2: consuntivo
            $table->dateTime('actual_start')->nullable();
            $table->dateTime('actual_end')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            // Idempotenza del generatore: una sola visita per regola e data calcolata.
            // In MySQL più righe con visit_rule_id NULL (extra) sono ammesse.
            $table->unique(['visit_rule_id', 'original_date']);
            $table->index(['tenant_id', 'planned_start']);
            $table->index(['tenant_id', 'team_id', 'planned_start']);
            $table->index(['tenant_id', 'site_id', 'planned_start']);
            $table->index(['tenant_id', 'status']);

            $table->foreign(['tenant_id', 'site_id'])
                ->references(['tenant_id', 'id'])->on('sites')->restrictOnDelete();
            $table->foreign(['tenant_id', 'contract_id'])
                ->references(['tenant_id', 'id'])->on('contracts')->restrictOnDelete();
            $table->foreign(['tenant_id', 'visit_rule_id'])
                ->references(['tenant_id', 'id'])->on('visit_rules')->restrictOnDelete();
            $table->foreign(['tenant_id', 'team_id'])
                ->references(['tenant_id', 'id'])->on('teams')->restrictOnDelete();
        });

        Schema::create('intervention_assignees', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('intervention_id');
            $table->ulid('employee_id');
            $table->timestamps();

            $table->primary(['intervention_id', 'employee_id']);
            $table->index(['tenant_id', 'employee_id']);
            $table->foreign(['tenant_id', 'intervention_id'])
                ->references(['tenant_id', 'id'])->on('interventions')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'employee_id'])
                ->references(['tenant_id', 'id'])->on('employees')->restrictOnDelete();
        });

        Schema::create('intervention_tasks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('intervention_id');
            // FK sulla sola colonna: se l'attività del contratto sparisce, lo storico resta.
            $table->foreignUlid('contract_task_id')->nullable()->constrained('contract_tasks')->nullOnDelete();

            // Copia dei dati al momento della generazione (lo storico non cambia se cambia il contratto)
            $table->string('area_name')->nullable();
            $table->string('activity_name');
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);

            // Fase 2: checklist
            $table->timestamp('done_at')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'intervention_id'])
                ->references(['tenant_id', 'id'])->on('interventions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intervention_tasks');
        Schema::dropIfExists('intervention_assignees');
        Schema::dropIfExists('interventions');
    }
};
