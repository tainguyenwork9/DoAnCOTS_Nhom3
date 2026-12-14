<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ho_so_ekyc', function (Blueprint $t) {
            $t->id();
            $t->string('so_cccd');
            $t->string('anh_cccd_truoc');
            $t->string('anh_cccd_sau');
            $t->string('so_gplx');
            $t->string('anh_gplx');
            $t->string('trang_thai', 20)->default('cho_duyet');
            $t->string('ly_do_tu_choi')->nullable();
            $t->foreignId('nguoi_duyet_id')->nullable()->constrained('nguoi_dung');
            $t->foreignId('nguoi_dung_id')->unique()->constrained('nguoi_dung');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ho_so_ekyc');
    }
};
