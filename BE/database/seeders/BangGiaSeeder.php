<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BangGiaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (DB::table('xe')->get() as $x) {
            $mau = XeSeeder::mau($x->hang_xe, $x->dong_xe);
            $gioCung = $mau['gia_gio'] ?? 50000;

            DB::table('bang_gia')->insert([
                'gia_theo_gio' => $gioCung,
                'gia_theo_ngay' => $mau['gia_ngay'] ?? 500000,
                'phu_thu_gio_cao_diem' => 20,
                'phu_thu_cuoi_tuan' => 10,
                'phu_thu_ngay_le' => 50,
                // Phí trả xe trễ bằng giá thuê 1 giờ
                'phi_tre_moi_gio' => $gioCung,
                'xe_id' => $x->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
