<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LoaiXeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Xe máy', 0.8, 20000], ['Ô tô 4 chỗ', 1.2, 30000], ['Ô tô 7 chỗ', 1.5, 30000], ['Xe bán tải', 2.0, 25000]] as [$name,$factor,$giaNen]) {
            DB::table('loai_xe')->insert(['ten' => $name, 'he_so_gia_san' => $factor, 'gia_nen' => $giaNen]);
        }
    }
}
