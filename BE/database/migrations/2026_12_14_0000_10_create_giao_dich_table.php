<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('giao_dich', function (Blueprint $t) {
            $t->id();
            $t->string('ma_giao_dich', 50)->unique();
            $t->string('loai', 20);
            $t->string('cong_thanh_toan', 20);
            $t->unsignedBigInteger('so_tien')->default(0);
            $t->string('trang_thai', 20)->default('cho_duyet');
            $t->timestamp('thoi_diem_thanh_toan')->nullable();
            $t->foreignId('don_dat_xe_id')->constrained('don_dat_xe');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('giao_dich');
    }
};
