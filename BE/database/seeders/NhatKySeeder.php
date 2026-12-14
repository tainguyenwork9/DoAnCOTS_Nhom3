<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NhatKySeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('don_dat_xe')->limit(30)->get() as $d) {
            DB::table('nhat_ky')->insert(['hanh_dong' => 'seed_demo', 'ten_bang' => 'don_dat_xe', 'ban_ghi_id' => $d->id, 'gia_tri_moi' => json_encode(['trang_thai' => $d->trang_thai]), 'created_at' => $d->created_at, 'updated_at' => $d->updated_at]);
        }
    }
}
