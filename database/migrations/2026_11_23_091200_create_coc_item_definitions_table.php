<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_item_definitions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('item_code')->unique();
            $table->string('item_name', 120);
            $table->string('category', 40)->default('buildings');
            $table->foreignId('coc_sub_category_id')
                ->nullable()
                ->constrained('coc_sub_categories')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['category', 'coc_sub_category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_item_definitions');
    }
};
