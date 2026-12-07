<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Login unico, un'impresa per utente: users.tenant_id (nullo solo per il super-admin).
 * La tabella users di base è quella creata da Laravel; l'email resta unica a livello globale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUlid('tenant_id')->nullable()->after('id')
                ->constrained('tenants')->cascadeOnDelete();
            $table->string('role', 20)->default('operator')->after('password'); // owner | team_leader | operator | super_admin
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable();

            $table->index(['tenant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'role']);
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['role', 'is_active', 'last_login_at']);
        });
    }
};
