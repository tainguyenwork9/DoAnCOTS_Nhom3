<?php

namespace Database\Factories;

use App\Models\Tram;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tram> */
class TramFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ten' => 'Trạm '.fake()->streetName(),
            'dia_chi' => fake()->address(),
            'vi_do' => fake()->randomFloat(7, 16.0, 16.1),
            'kinh_do' => fake()->randomFloat(7, 108.15, 108.25),
        ];
    }
}
