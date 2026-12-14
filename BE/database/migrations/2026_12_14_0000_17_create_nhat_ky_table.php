<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhat_ky', function (Blueprint $t) {
            $t->id();
            $t->string('hanh_dong', 100);
            $t->string('ten_bang', 100)->index();
            $t->unsignedBigInteger('ban_ghi_id')->index();
            $t->json('gia_tri_cu')->nullable();
            $t->json('gia_tri_moi')->nullable();
            $t->foreignId('nguoi_dung_id')->nullable()->constrained('nguoi_dung');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nhat_ky');
    }
};
