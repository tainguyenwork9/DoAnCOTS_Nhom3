<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ngay_le', function (Blueprint $t) {
            $t->id();
            $t->date('ngay')->unique();
            $t->string('ten');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ngay_le');
    }
};
