<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inviti ad accedere all'app inviati dal titolare a un dipendente.
 * Del token si salva solo l'hash: il link in chiaro esiste solo nell'email.
 * L'account (users) viene creato quando l'invito è accettato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->ulid('employee_id');
            $table->string('email');
            $table->string('role', 20);                       // team_leader | operator
            $table->char('token_hash', 64)->unique();         // sha256 del token
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'employee_id']);
            $table->index('email');
            $table->foreign(['tenant_id', 'employee_id'])
                ->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
