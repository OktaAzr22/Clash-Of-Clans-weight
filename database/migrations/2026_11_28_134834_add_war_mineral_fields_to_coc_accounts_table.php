<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coc_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('coc_accounts', 'is_war_roster')) {
                $table->boolean('is_war_roster')->default(false)->after('description');
            }
            if (!Schema::hasColumn('coc_accounts', 'war_mineral_ge')) {
                $table->unsignedBigInteger('war_mineral_ge')->nullable()->after('is_war_roster');
            }
            if (!Schema::hasColumn('coc_accounts', 'war_mineral_de')) {
                $table->unsignedInteger('war_mineral_de')->nullable()->after('war_mineral_ge');
            }
            if (!Schema::hasColumn('coc_accounts', 'needs_mineral_update')) {
                $table->boolean('needs_mineral_update')->default(false)->after('war_mineral_de');
            }
            if (!Schema::hasColumn('coc_accounts', 'mineral_updated_at')) {
                $table->timestamp('mineral_updated_at')->nullable()->after('needs_mineral_update');
            }
        });
    }

    public function down(): void
    {
        Schema::table('coc_accounts', function (Blueprint $table) {
            $cols = ['is_war_roster', 'war_mineral_ge', 'war_mineral_de', 'needs_mineral_update', 'mineral_updated_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('coc_accounts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};