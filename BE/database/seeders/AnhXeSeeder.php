<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnhXeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('xe')->get(['id', 'hang_xe', 'dong_xe']) as $x) {
            $anh = XeSeeder::mau($x->hang_xe, $x->dong_xe)['anh'] ?? [];
            if (! $anh) {
                continue;
            }
            // Ảnh 1 chụp phía trước (chéo, thấy cả bên trái), ảnh 2 (nếu có) chụp phía sau
            $truoc = $anh[0];
            $sau = $anh[1] ?? $anh[0];
            foreach (['truoc' => $truoc, 'sau' => $sau, 'trai' => $truoc, 'phai' => $sau] as $viTri => $duongDan) {
                DB::table('anh_xe')->insert([
                    'duong_dan' => $duongDan,
                    'vi_tri' => $viTri,
                    'xe_id' => $x->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
}
