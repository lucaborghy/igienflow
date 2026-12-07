<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Popola il database di sviluppo con l'impresa demo.
     *
     * Niente WithoutModelEvents: i modelli di dominio compilano tenant_id e ULID tramite eventi.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
