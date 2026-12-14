<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vi_tri_xe', function (Blueprint $t) {
            $t->id();
            $t->decimal('vi_do', 10, 7);
            $t->decimal('kinh_do', 10, 7);
            $t->timestamp('thoi_diem')->index();
            $t->foreignId('xe_id')->constrained('xe')->cascadeOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vi_tri_xe');
    }
};
