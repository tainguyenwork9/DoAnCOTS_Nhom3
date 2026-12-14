<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TinNhanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('don_dat_xe')->limit(20)->get() as $d) {
            DB::table('tin_nhan')->insert(['noi_dung' => 'Xin xác nhận thời gian và địa điểm giao nhận xe.', 'don_dat_xe_id' => $d->id, 'nguoi_gui_id' => $d->nguoi_thue_id, 'created_at' => $d->created_at, 'updated_at' => $d->created_at]);
        }
    }
}
