<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class HoSoEkycSeeder extends Seeder
{
    public function run(): void
    {
        $vaiTro = DB::table('vai_tro')->whereIn('ten', ['nguoi_thue', 'chu_xe'])->pluck('id');
        $users = DB::table('nguoi_dung')
            ->whereIn('vai_tro_id', $vaiTro)
            ->where('trang_thai_ekyc', '!=', 'chua_gui')
            ->orderBy('id')
            ->get();

        foreach ($users as $i => $user) {
            // Số CCCD hợp lệ: mã tỉnh 048 (Đà Nẵng), giới tính/thế kỷ, 2 số cuối năm sinh.
            $nu = $i % 2 === 1;
            $namSinh = 1990 + $i;
            $soCccd = '048'.($nu ? '1' : '0').substr((string) $namSinh, 2, 2).sprintf('%06d', $user->id);
            $ngaySinh = $namSinh.'-05-'.sprintf('%02d', 10 + $i);

            DB::table('ho_so_ekyc')->insert([
                'so_cccd' => Crypt::encryptString($soCccd),
                'ngay_sinh' => $ngaySinh,
                'gioi_tinh' => $nu ? 'nu' : 'nam',
                'anh_cccd_truoc' => 'demo/cccd-truoc.jpg',
                'anh_cccd_sau' => 'demo/cccd-sau.jpg',
                'so_gplx' => Crypt::encryptString('48'.sprintf('%010d', $user->id)),
                'ngay_het_han_gplx' => now()->addYears(5)->toDateString(),
                'anh_gplx' => 'demo/gplx.jpg',
                'ket_qua_kiem_tra' => json_encode(['cau_truc_cccd' => 'hop_le', 'ma_qr' => 'khop', 'can_kiem_tra_ky' => false]),
                'trang_thai' => $user->trang_thai_ekyc,
                'ly_do_tu_choi' => $user->trang_thai_ekyc === 'tu_choi' ? 'Ảnh không rõ' : null,
                'nguoi_dung_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
