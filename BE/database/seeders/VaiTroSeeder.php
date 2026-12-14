<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VaiTroSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('vai_tro')->insert([['ten' => 'admin'], ['ten' => 'chu_xe'], ['ten' => 'nguoi_thue']]);
    }
}
