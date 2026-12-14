<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ban_giao', function (Blueprint $t) {
            $t->id();
            $t->string('loai', 20);
            $t->unsignedInteger('so_km')->default(0);
            $t->unsignedInteger('muc_nhien_lieu')->nullable();
            $t->unsignedBigInteger('phu_phi')->default(0);
            $t->text('ghi_chu')->nullable();
            $t->timestamp('thoi_diem_xac_nhan')->nullable();
            $t->foreignId('don_dat_xe_id')->constrained('don_dat_xe');
            $t->unique(['don_dat_xe_id', 'loai']);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ban_giao');
    }
};
