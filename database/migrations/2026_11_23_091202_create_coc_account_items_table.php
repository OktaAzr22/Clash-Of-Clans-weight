<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_account_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_account_id')
                ->constrained('coc_accounts')
                ->cascadeOnDelete();
            $table->string('category', 40);
            $table->unsignedBigInteger('item_code');
            $table->string('item_name', 120);
            $table->unsignedInteger('total_count')->default(1);
            $table->unsignedInteger('max_level')->nullable();
            $table->json('levels_detail')->nullable();
            $table->timestamps();

            $table->index(['coc_account_id', 'category']);
            $table->index('item_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_account_items');
    }
};