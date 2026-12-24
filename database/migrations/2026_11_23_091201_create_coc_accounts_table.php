<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('tag', 20)->unique();
            $table->string('name', 120);
            $table->string('clan_tag', 20)->nullable()->index();
            $table->string('clan_name', 120)->nullable();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('town_hall_level')->nullable();
            $table->unsignedTinyInteger('builder_hall_level')->nullable();
            $table->unsignedBigInteger('source_timestamp')->nullable();
            $table->string('data_hash', 64)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_accounts');
    }
};