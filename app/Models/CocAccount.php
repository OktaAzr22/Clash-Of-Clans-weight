<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CocAccount extends Model
{
    protected $table = 'coc_accounts';

    protected $fillable = [
        'tag',
        'name',
        'clan_tag',
        'clan_name',
        'description',
        'town_hall_level',
        'builder_hall_level',
        'source_timestamp',
        'data_hash',
        'last_synced_at',
        'is_war_roster',
        'war_mineral_ge',
        'war_mineral_de',
        'needs_mineral_update',
        'mineral_updated_at',
        'last_upgrade_summary',
        'account_tier',
        'is_pursuing_roster',
        'tier_evaluated_at',
    ];

    protected $casts = [
        'town_hall_level' => 'integer',
        'builder_hall_level' => 'integer',
        'source_timestamp' => 'integer',
        'last_synced_at' => 'datetime',
        'is_war_roster' => 'boolean',
        'war_mineral_ge' => 'integer',
        'war_mineral_de' => 'integer',
        'needs_mineral_update' => 'boolean',
        'mineral_updated_at' => 'datetime',
        'is_pursuing_roster' => 'boolean',
        'tier_evaluated_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(CocAccountItem::class, 'coc_account_id');
    }

    public static function normalizeTag(string $rawTag): string
    {
        $clean = strtoupper(trim($rawTag));
        if ($clean !== '' && !str_starts_with($clean, '#')) {
            $clean = '#' . $clean;
        }
        return $clean;
    }

    public function clan()
    {
        return $this->belongsTo(CocClan::class, 'clan_tag', 'tag');
    }

    public function getFormattedMineralGeAttribute(): string
    {
        if ($this->war_mineral_ge === null) {
            return '-';
        }
        return number_format((int) $this->war_mineral_ge, 0, ',', '.');
    }

    public function mineralLogs()
    {
        return $this->hasMany(CocMineralLog::class, 'coc_account_id')->latest();
    }
}