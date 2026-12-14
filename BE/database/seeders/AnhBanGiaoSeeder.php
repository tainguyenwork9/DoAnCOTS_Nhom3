<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnhBanGiaoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('ban_giao')->get() as $g) {
            DB::table('anh_ban_giao')->insert(['duong_dan' => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&w=900&q=80', 'vi_tri' => 'tong_quan', 'ban_giao_id' => $g->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
