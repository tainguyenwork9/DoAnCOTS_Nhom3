<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TranhChapSeeder extends Seeder
{
    public function run(): void
    {
        $d = DB::table('don_dat_xe')->where('trang_thai', 'dang_tranh_chap')->first();
        if ($d) {
            DB::table('tranh_chap')->insert(['ly_do' => 'Cần xác minh tình trạng xe sau chuyến đi.', 'trang_thai' => 'dang_mo', 'boi_thuong' => 0, 'don_dat_xe_id' => $d->id, 'nguoi_bao_id' => $d->nguoi_thue_id, 'created_at' => $d->created_at, 'updated_at' => $d->updated_at]);
        }
    }
}
