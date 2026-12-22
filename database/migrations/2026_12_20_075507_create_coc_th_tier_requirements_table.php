<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coc_th_tier_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('town_hall_level')->index();
            $table->string('tier', 20)->index(); // 'roster' atau 'standar'
            $table->unsignedInteger('item_code');
            $table->unsignedSmallInteger('min_level');
            $table->timestamps();

            $table->unique(['town_hall_level', 'tier', 'item_code'], 'th_tier_item_unique');
        });

        Schema::table('coc_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('coc_accounts', 'account_tier')) {
                $table->string('account_tier', 20)->nullable()->index(); // 'roster', 'standar', 'prematur', null
            }
            if (!Schema::hasColumn('coc_accounts', 'is_pursuing_roster')) {
                $table->boolean('is_pursuing_roster')->default(false)->index();
            }
            if (!Schema::hasColumn('coc_accounts', 'tier_evaluated_at')) {
                $table->timestamp('tier_evaluated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('coc_accounts', function (Blueprint $table) {
            $cols = [];
            foreach (['account_tier', 'is_pursuing_roster', 'tier_evaluated_at'] as $col) {
                if (Schema::hasColumn('coc_accounts', $col)) {
                    $cols[] = $col;
                }
            }
            if (count($cols) > 0) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('coc_th_tier_requirements');
    }
};