<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loai_xe', function (Blueprint $t) {
            $t->id();
            $t->string('ten', 100);
            $t->decimal('he_so_gia_san', 5, 2)->default(1);
            $t->softDeletes();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loai_xe');
    }
};
