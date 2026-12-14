<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bang_gia', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('gia_theo_gio')->default(0);
            $t->unsignedInteger('gia_theo_ngay')->default(0);
            $t->decimal('phu_thu_gio_cao_diem', 5, 2)->default(0);
            $t->decimal('phu_thu_cuoi_tuan', 5, 2)->default(0);
            $t->decimal('phu_thu_ngay_le', 5, 2)->default(0);
            $t->unsignedInteger('phi_tre_moi_gio')->default(0);
            $t->foreignId('xe_id')->unique()->constrained('xe')->cascadeOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bang_gia');
    }
};
