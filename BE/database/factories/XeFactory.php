<?php

namespace Database\Factories;

use App\Enums\TrangThaiXe;
use App\Models\LoaiXe;
use App\Models\NguoiDung;
use App\Models\Tram;
use App\Models\Xe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Xe> */
class XeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'bien_so' => fake()->unique()->numerify('43C1-###.##'),
            'hang_xe' => fake()->randomElement(['Honda', 'Yamaha', 'Toyota']),
            'dong_xe' => fake()->randomElement(['Vision', 'Grande', 'Vios']),
            'nam_san_xuat' => 2023,
            'anh_dang_ky' => 'demo/registration.svg',
            'trang_thai' => TrangThaiXe::SanSang,
            'vi_do' => fake()->randomFloat(7, 16.0, 16.1),
            'kinh_do' => fake()->randomFloat(7, 108.15, 108.25),
            'chu_xe_id' => NguoiDung::factory()->chuXe(),
            'loai_xe_id' => LoaiXe::factory(),
            'tram_id' => Tram::factory(),
        ];
    }
}
