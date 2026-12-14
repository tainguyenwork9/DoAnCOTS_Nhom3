<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DanhGiaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('don_dat_xe')->where('trang_thai', 'hoan_thanh')->get() as $d) {
            DB::table('danh_gia')->insert(['so_sao' => 5, 'nhan_xet' => 'Xe sạch, giao nhận đúng giờ.', 'don_dat_xe_id' => $d->id, 'nguoi_thue_id' => $d->nguoi_thue_id, 'created_at' => $d->created_at, 'updated_at' => $d->updated_at]);
        }
    }
}
