<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tram', function (Blueprint $t) {
            $t->id();
            $t->string('ten');
            $t->string('dia_chi');
            $t->decimal('vi_do', 10, 7);
            $t->decimal('kinh_do', 10, 7);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tram');
    }
};
