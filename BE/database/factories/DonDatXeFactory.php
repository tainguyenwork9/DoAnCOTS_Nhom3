<?php

namespace Database\Factories;

use App\Enums\TrangThaiDon;
use App\Models\DonDatXe;
use App\Models\NguoiDung;
use App\Models\Xe;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DonDatXe> */
class DonDatXeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'ma_don' => 'BK'.fake()->unique()->numerify('######'),
            'thoi_gian_nhan' => now()->addDay(),
            'thoi_gian_tra' => now()->addDays(2),
            'trang_thai' => TrangThaiDon::DangGiuCho,
            'han_giu_cho' => now()->addMinutes(10),
            'chi_phi_du_kien' => 120000,
            'tien_coc' => 36000,
            'nguoi_thue_id' => NguoiDung::factory(),
            'xe_id' => Xe::factory(),
        ];
    }
}
