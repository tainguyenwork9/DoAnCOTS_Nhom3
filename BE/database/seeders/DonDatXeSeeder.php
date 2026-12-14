<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DonDatXeSeeder extends Seeder
{
    public function run(): void
    {
        $nguoiThueRoleId = DB::table('vai_tro')
            ->where('ten', 'nguoi_thue')
            ->value('id');
        $users = DB::table('nguoi_dung')
            ->where('vai_tro_id', $nguoiThueRoleId)
            ->pluck('id')
            ->values();
        $cars = DB::table('xe')->pluck('id')->values();
        $giaNgay = DB::table('bang_gia')->pluck('gia_theo_ngay', 'xe_id');
        $states = ['hoan_thanh', 'dang_thue', 'da_duyet', 'cho_chu_xe_duyet', 'da_huy', 'dang_giu_cho', 'dang_tranh_chap'];

        if ($users->isEmpty() || $cars->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 24; $i++) {
            $start = now()->subMonths($i % 6)->subDays(($i * 3) % 25);
            $status = $states[$i % count($states)];
            $xeId = $cars[$i % $cars->count()];
            // Đơn thuê 1 ngày: chi phí = giá ngày của xe, cọc 30% làm tròn lên nghìn đồng
            $chiPhi = (int) ($giaNgay[$xeId] ?? 500000);
            $coc = (int) (ceil($chiPhi * 0.3 / 1000) * 1000);

            DB::table('don_dat_xe')->insert([
                'ma_don' => sprintf('VDS%06d', $i + 1),
                'thoi_gian_nhan' => $start,
                'thoi_gian_tra' => $start->copy()->addDays(1),
                'trang_thai' => $status,
                'han_giu_cho' => $status === 'dang_giu_cho' ? now()->addMinutes(10) : null,
                'chi_phi_du_kien' => $chiPhi,
                'tien_coc' => $coc,
                'chi_phi_cuoi' => $status === 'hoan_thanh' ? $chiPhi : null,
                'nguoi_thue_id' => $users[$i % $users->count()],
                'xe_id' => $xeId,
                'created_at' => $start,
                'updated_at' => $start,
            ]);
        }
    }
}
