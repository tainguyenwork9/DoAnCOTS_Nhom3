<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BanGiaoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('don_dat_xe')->whereIn('trang_thai', ['hoan_thanh', 'dang_thue'])->get() as $d) {
            foreach (['ban_giao', 'nhan_lai'] as $i => $type) {
                if ($i === 0 || $d->trang_thai === 'hoan_thanh') {
                    DB::table('ban_giao')->insert(['loai' => $type, 'so_km' => 12000 + $i * 100, 'muc_nhien_lieu' => 80, 'phu_phi' => 0, 'ghi_chu' => 'Biên bản mẫu', 'thoi_diem_xac_nhan' => $d->created_at, 'don_dat_xe_id' => $d->id, 'created_at' => $d->created_at, 'updated_at' => $d->updated_at]);
                }
            }
        }
    }
}
