<?php

namespace Database\Factories;

use App\Models\LoaiXe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LoaiXe> */
class LoaiXeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['ten' => 'Loại '.fake()->unique()->word(), 'he_so_gia_san' => 1];
    }
}
