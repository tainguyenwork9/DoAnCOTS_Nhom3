<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xe', function (Blueprint $t) {
            $t->id();
            $t->string('bien_so', 20)->unique();
            $t->string('hang_xe', 100);
            $t->string('dong_xe', 100);
            $t->year('nam_san_xuat');
            $t->text('mo_ta')->nullable();
            $t->string('anh_dang_ky');
            $t->string('trang_thai', 30)->default('cho_duyet')->index();
            $t->decimal('vi_do', 10, 7)->nullable();
            $t->decimal('kinh_do', 10, 7)->nullable();
            $t->softDeletes();
            $t->foreignId('chu_xe_id')->constrained('nguoi_dung');
            $t->foreignId('loai_xe_id')->constrained('loai_xe');
            $t->foreignId('tram_id')->constrained('tram')->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xe');
    }
};
