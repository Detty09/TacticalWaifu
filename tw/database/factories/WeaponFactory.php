<?php

namespace Database\Factories;

use App\Models\Weapon;
use Illuminate\Database\Eloquent\Factories\Factory;

class WeaponFactory extends Factory
{
    protected $model = Weapon::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word(),
            'is_official' => true,
        ];
    }
}
