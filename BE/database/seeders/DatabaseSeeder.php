<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([VaiTroSeeder::class, TramSeeder::class, LoaiXeSeeder::class, NgayLeSeeder::class, NguoiDungSeeder::class, HoSoEkycSeeder::class, XeSeeder::class, AnhXeSeeder::class, BangGiaSeeder::class, DonDatXeSeeder::class, GiaoDichSeeder::class, BanGiaoSeeder::class, AnhBanGiaoSeeder::class, TinNhanSeeder::class, DanhGiaSeeder::class, TranhChapSeeder::class, ThongBaoSeeder::class, NhatKySeeder::class]);
    }
}
