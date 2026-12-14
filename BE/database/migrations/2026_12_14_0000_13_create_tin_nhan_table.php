<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tin_nhan', function (Blueprint $t) {
            $t->id();
            $t->text('noi_dung')->nullable();
            $t->string('duong_dan_anh')->nullable();
            $t->timestamp('thoi_diem_doc')->nullable();
            $t->foreignId('don_dat_xe_id')->constrained('don_dat_xe');
            $t->index('don_dat_xe_id');
            $t->foreignId('nguoi_gui_id')->constrained('nguoi_dung');
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tin_nhan');
    }
};
