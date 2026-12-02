<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coc_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('coc_accounts', 'last_upgrade_summary')) {
                $table->text('last_upgrade_summary')->nullable()->after('needs_mineral_update');
            }
        });

        Schema::create('coc_mineral_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coc_account_id')->constrained('coc_accounts')->cascadeOnDelete();
            $table->unsignedTinyInteger('town_hall_level')->nullable();
            $table->unsignedBigInteger('old_mineral_ge')->nullable();
            $table->unsignedBigInteger('new_mineral_ge');
            $table->bigInteger('diff_ge')->nullable();
            $table->unsignedInteger('old_mineral_de')->nullable();
            $table->unsignedInteger('new_mineral_de')->nullable();
            $table->integer('diff_de')->nullable();
            $table->text('upgrade_notes')->nullable();
            $table->text('conclusion')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coc_mineral_logs');

        Schema::table('coc_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('coc_accounts', 'last_upgrade_summary')) {
                $table->dropColumn('last_upgrade_summary');
            }
        });
    }
};