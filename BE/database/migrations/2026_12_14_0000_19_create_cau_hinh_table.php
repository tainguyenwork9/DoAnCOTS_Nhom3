<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cau_hinh', function (Blueprint $t) {
            $t->id();
            $t->string('khoa', 100)->unique();
            $t->string('gia_tri');
            $t->string('mo_ta')->nullable();
            $t->timestamps();
        });

        $macDinh = [
            ['ty_le_coc', '30', 'Tỷ lệ tiền cọc trên chi phí dự kiến (%)'],
            ['hoan_coc_tren_24h', '100', 'Hoàn cọc khi hủy trước giờ nhận xe hơn 24 giờ (%)'],
            ['hoan_coc_2_24h', '50', 'Hoàn cọc khi hủy trước giờ nhận xe từ 2 đến 24 giờ (%)'],
            ['hoan_coc_duoi_2h', '0', 'Hoàn cọc khi hủy trước giờ nhận xe dưới 2 giờ (%)'],
            ['gio_cao_diem_bat_dau', '17', 'Giờ bắt đầu khung cao điểm'],
            ['gio_cao_diem_ket_thuc', '20', 'Giờ kết thúc khung cao điểm'],
            ['thoi_gian_giu_cho', '10', 'Thời gian giữ chỗ chờ thanh toán (phút)'],
            ['ban_kinh_tim_kiem', '5', 'Bán kính tìm xe quanh vị trí người dùng (km)'],
        ];
        foreach ($macDinh as [$khoa, $giaTri, $moTa]) {
            DB::table('cau_hinh')->insert([
                'khoa' => $khoa,
                'gia_tri' => $giaTri,
                'mo_ta' => $moTa,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cau_hinh');
    }
};
