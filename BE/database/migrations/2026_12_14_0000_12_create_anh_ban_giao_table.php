<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anh_ban_giao', function (Blueprint $t) {
            $t->id();
            $t->string('duong_dan');
            $t->string('vi_tri', 20);
            $t->foreignId('ban_giao_id')->constrained('ban_giao')->cascadeOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anh_ban_giao');
    }
};
