<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('don_dat_xe', function (Blueprint $t) {
            $t->id();
            $t->string('ma_don', 20)->unique();
            $t->dateTime('thoi_gian_nhan')->index();
            $t->dateTime('thoi_gian_tra')->index();
            $t->string('trang_thai', 30)->default('dang_giu_cho')->index();
            $t->timestamp('han_giu_cho')->nullable()->index();
            $t->unsignedBigInteger('chi_phi_du_kien')->default(0);
            $t->unsignedBigInteger('tien_coc')->default(0);
            $t->unsignedBigInteger('chi_phi_cuoi')->nullable();
            $t->string('ly_do_huy')->nullable();
            $t->foreignId('nguoi_thue_id')->constrained('nguoi_dung');
            $t->foreignId('xe_id')->constrained('xe');
            $t->index('xe_id');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('don_dat_xe');
    }
};
