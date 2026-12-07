<?php

namespace Database\Factories;

use App\Enums\AreaType;
use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Da usare dentro $tenant->execute(), con ->for($site).
 *
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(AreaType::cases());

        return [
            'name' => $type->label().' '.fake()->unique()->numberBetween(1, 9999),
            'type' => $type,
            'floor' => fake()->randomElement(['Piano terra', 'Primo piano', 'Secondo piano']),
            'square_meters' => fake()->numberBetween(10, 400),
            'sort_order' => 0,
        ];
    }
}
