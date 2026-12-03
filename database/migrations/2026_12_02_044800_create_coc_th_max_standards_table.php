<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_th_max_standards', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('town_hall_level')->index();
            $table->string('item_code')->index();
            $table->unsignedSmallInteger('max_count')->default(1);
            $table->unsignedSmallInteger('max_level')->default(1);
            $table->boolean('is_verified')->default(false); // penanda sudah dikoreksi manual
            $table->timestamps();

            $table->unique(['town_hall_level', 'item_code'], 'th_item_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_th_max_standards');
    }
};