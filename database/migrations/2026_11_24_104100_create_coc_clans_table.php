<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_clans', function (Blueprint $table) {
            $table->id();
            $table->string('tag', 20)->unique();
            $table->string('name', 120);
            $table->string('badge_url')->nullable();
            $table->unsignedInteger('clan_level')->default(1);
            $table->string('type', 40)->nullable();
            $table->string('location_name', 100)->nullable();
            $table->string('war_league_name', 100)->nullable();
            $table->string('war_frequency', 40)->nullable();
            $table->unsignedTinyInteger('required_townhall_level')->nullable();
            $table->unsignedInteger('clan_points')->default(0);
            $table->unsignedInteger('war_win_streak')->default(0);
            $table->unsignedInteger('war_wins')->default(0);
            $table->unsignedInteger('war_losses')->default(0);
            $table->unsignedInteger('war_ties')->default(0);
            $table->unsignedTinyInteger('members_count')->default(0);
            $table->boolean('is_war_log_public')->default(true);
            $table->text('notes')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_clans');
    }
};