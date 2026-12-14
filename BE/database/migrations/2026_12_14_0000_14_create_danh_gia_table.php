<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('danh_gia', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('so_sao')->default(5);
            $t->text('nhan_xet')->nullable();
            $t->foreignId('don_dat_xe_id')->unique()->constrained('don_dat_xe');
            $t->foreignId('nguoi_thue_id')->constrained('nguoi_dung');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('danh_gia');
    }
};
