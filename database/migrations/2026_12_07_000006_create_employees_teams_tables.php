<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dipendenti (risorse pianificabili, con account facoltativo), squadre e indisponibilità.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            // Account facoltativo: un operatore può essere pianificato anche senza login.
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->decimal('weekly_hours', 5, 2)->nullable();       // ore contrattuali settimanali
            $table->date('hired_on')->nullable();
            $table->date('left_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'is_active']);
        });

        Schema::create('teams', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name');
            $table->string('color', 7)->nullable();                  // colore nel calendario
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('team_id');
            $table->ulid('employee_id');
            $table->boolean('is_leader')->default(false);            // capo squadra
            $table->timestamps();

            $table->primary(['team_id', 'employee_id']);
            $table->foreign(['tenant_id', 'team_id'])
                ->references(['tenant_id', 'id'])->on('teams')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'employee_id'])
                ->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
        });

        Schema::create('employee_unavailabilities', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('employee_id');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason', 30)->nullable();                // vacation | leave | other (nessun dato sanitario)
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->foreign(['tenant_id', 'employee_id'])
                ->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
            $table->index(['tenant_id', 'employee_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_unavailabilities');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('employees');
    }
};
