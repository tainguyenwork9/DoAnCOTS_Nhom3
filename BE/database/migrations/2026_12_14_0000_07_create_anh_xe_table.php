<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anh_xe', function (Blueprint $t) {
            $t->id();
            $t->string('duong_dan');
            $t->string('vi_tri', 20);
            $t->foreignId('xe_id')->constrained('xe')->cascadeOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anh_xe');
    }
};
