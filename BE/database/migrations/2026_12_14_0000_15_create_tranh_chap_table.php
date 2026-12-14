<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tranh_chap', function (Blueprint $t) {
            $t->id();
            $t->text('ly_do');
            $t->string('trang_thai', 20)->default('dang_mo');
            $t->unsignedBigInteger('boi_thuong')->default(0);
            $t->text('ket_luan')->nullable();
            $t->timestamp('thoi_diem_xu_ly')->nullable();
            $t->foreignId('don_dat_xe_id')->constrained('don_dat_xe');
            $t->foreignId('nguoi_bao_id')->constrained('nguoi_dung');
            $t->foreignId('nguoi_xu_ly_id')->nullable()->constrained('nguoi_dung');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tranh_chap');
    }
};
