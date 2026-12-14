<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class NguoiDungSeeder extends Seeder
{
    public function run(): void
    {
        $roles = DB::table('vai_tro')->pluck('id', 'ten');
        $list = [['admin@vds.vn', 'Quản trị viên', '0905000001', 'admin', 'hoat_dong', 'da_duyet']];
        for ($i = 1; $i <= 3; $i++) {
            $list[] = ["chuxe$i@vds.vn", "Chủ xe $i", sprintf('090500001%d', $i), 'chu_xe', 'hoat_dong', 'da_duyet'];
        } for ($i = 1; $i <= 5; $i++) {
            $list[] = ["thue$i@vds.vn", "Người thuê $i", sprintf('090500002%d', $i), 'nguoi_thue', $i === 5 ? 'tam_khoa' : 'hoat_dong', $i === 1 ? 'cho_duyet' : ($i === 2 ? 'chua_gui' : 'da_duyet')];
        } foreach ($list as [$email,$name,$phone,$role,$status,$ekyc]) {
            DB::table('nguoi_dung')->insert(['ten' => $name, 'email' => $email, 'so_dien_thoai' => $phone, 'password' => Hash::make('password'), 'ngon_ngu' => 'vi', 'trang_thai' => $status, 'trang_thai_ekyc' => $ekyc, 'vai_tro_id' => $roles[$role], 'email_verified_at' => $status === 'hoat_dong' ? now() : null, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
