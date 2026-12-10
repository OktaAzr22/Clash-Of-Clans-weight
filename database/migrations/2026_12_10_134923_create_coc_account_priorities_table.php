<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_account_priorities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_account_id')
                ->constrained('coc_accounts')
                ->cascadeOnDelete();
            $table->string('item_code', 50)->index();
            $table->unsignedInteger('target_level');
            $table->timestamps();

            $table->unique(['coc_account_id', 'item_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_account_priorities');
    }
};