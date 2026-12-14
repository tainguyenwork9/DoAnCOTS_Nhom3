<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nguoi_dung', function (Blueprint $t) {
            $t->id();
            $t->string('ten');
            $t->string('email', 100)->unique();
            $t->string('so_dien_thoai', 15)->unique();
            $t->string('password');
            $t->rememberToken();
            $t->string('dia_chi')->nullable();
            $t->string('ngon_ngu', 2)->default('vi');
            $t->string('trang_thai', 20)->default('chua_kich_hoat');
            $t->string('trang_thai_ekyc', 20)->default('chua_gui');
            $t->timestamp('email_verified_at')->nullable();
            $t->softDeletes();
            $t->foreignId('vai_tro_id')->constrained('vai_tro');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nguoi_dung');
    }
};
