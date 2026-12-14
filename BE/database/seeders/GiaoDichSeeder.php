<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GiaoDichSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('don_dat_xe')->get() as $i => $d) {
            $code = sprintf('TX%06d', $i + 1);
            DB::table('giao_dich')->insert(['ma_giao_dich' => 'DP-'.$code, 'loai' => 'dat_coc', 'cong_thanh_toan' => 'sepay', 'so_tien' => $d->tien_coc, 'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => $d->created_at, 'don_dat_xe_id' => $d->id, 'created_at' => $d->created_at, 'updated_at' => $d->created_at]);
            if ($i % 5 === 0) {
                DB::table('giao_dich')->insert(['ma_giao_dich' => 'RF-'.$code, 'loai' => 'hoan_coc', 'cong_thanh_toan' => 'local', 'so_tien' => (int) (ceil($d->tien_coc / 2 / 1000) * 1000), 'trang_thai' => 'thanh_cong', 'thoi_diem_thanh_toan' => $d->created_at, 'don_dat_xe_id' => $d->id, 'created_at' => $d->created_at, 'updated_at' => $d->created_at]);
            }
        }
    }
}
