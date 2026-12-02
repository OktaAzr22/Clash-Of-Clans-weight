<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('coc_clans', 'clan_role')) {
            Schema::table('coc_clans', function (Blueprint $table) {
                $table->string('clan_role', 20)->default('general')->after('name'); // 'main' | 'fodder' | 'general'
                $table->string('short_label', 50)->nullable()->after('clan_role'); // Contoh: "Tumbal 01"
            });
        }

        Schema::dropIfExists('coc_war_rotations');

        Schema::create('coc_war_rotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('round_number')->nullable()->index(); // Putaran 1..10
            $table->foreignId('main_clan_id')->constrained('coc_clans')->cascadeOnDelete();
            $table->foreignId('planned_fodder_clan_id')->nullable()->constrained('coc_clans')->nullOnDelete();
            $table->foreignId('fodder_clan_id')->nullable()->constrained('coc_clans')->nullOnDelete();
            $table->string('opponent_tag', 20)->nullable();
            $table->string('opponent_name', 120)->nullable();
            $table->date('war_date')->nullable()->index();
            $table->string('status', 20)->default('planned'); // 'planned' | 'preparation' | 'inWar' | 'warEnded'
            $table->string('match_status', 20)->default('pending'); // 'pending' | 'matched' | 'mismatched' | 'external'
            $table->boolean('is_verified')->default(false);
            $table->unsignedTinyInteger('team_size')->default(5);
            $table->timestamp('preparation_start_time')->nullable();
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->unsignedSmallInteger('main_stars')->nullable();
            $table->unsignedSmallInteger('opponent_stars')->nullable();
            $table->decimal('main_destruction', 5, 2)->nullable();
            $table->decimal('opponent_destruction', 5, 2)->nullable();
            $table->string('result', 20)->nullable(); // 'win' | 'lose' | 'tie' | 'pending'
            $table->string('source', 30)->default('generated'); // 'generated' | 'manual' | 'api_fodder'
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_war_rotations');

        if (Schema::hasColumn('coc_clans', 'clan_role')) {
            Schema::table('coc_clans', function (Blueprint $table) {
                $table->dropColumn(['clan_role', 'short_label']);
            });
        }
    }
};