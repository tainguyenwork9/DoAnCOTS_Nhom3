<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ThongBaoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('nguoi_dung')->get() as $u) {
            DB::table('thong_bao')->insert(['loai' => 'he_thong', 'tieu_de' => 'Chào mừng đến VDS', 'noi_dung' => 'Hồ sơ và các chuyến thuê xe của bạn đã sẵn sàng.', 'nguoi_dung_id' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
