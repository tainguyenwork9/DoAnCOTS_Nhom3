<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TramSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['Hải Châu', 16.0610, 108.2200], ['Sơn Trà', 16.0900, 108.2500], ['Ngũ Hành Sơn', 16.0112, 108.2507], ['Liên Chiểu', 16.0700, 108.1500], ['Cẩm Lệ', 16.0200, 108.1900], ['Sân bay Đà Nẵng', 16.0439, 108.1994]] as [$name,$lat,$lng]) {
            DB::table('tram')->insert(['ten' => $name, 'dia_chi' => $name.', Đà Nẵng', 'vi_do' => $lat, 'kinh_do' => $lng, 'ban_kinh' => 8000]);
        }
    }
}
