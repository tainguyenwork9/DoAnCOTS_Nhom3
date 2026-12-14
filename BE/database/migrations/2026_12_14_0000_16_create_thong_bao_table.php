<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thong_bao', function (Blueprint $t) {
            $t->id();
            $t->string('loai', 50);
            $t->string('tieu_de');
            $t->text('noi_dung');
            $t->timestamp('thoi_diem_doc')->nullable();
            $t->foreignId('nguoi_dung_id')->constrained('nguoi_dung');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thong_bao');
    }
};
