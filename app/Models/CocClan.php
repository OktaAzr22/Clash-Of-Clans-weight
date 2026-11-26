<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CocClan extends Model
{
    protected $fillable = [
        'tag',
        'name',
        'badge_url',
        'clan_level',
        'type',
        'location_name',
        'war_league_name',
        'war_frequency',
        'required_townhall_level',
        'clan_points',
        'war_win_streak',
        'war_wins',
        'war_losses',
        'war_ties',
        'members_count',
        'is_war_log_public',
        'notes',
        'last_synced_at',
        'clan_role',
        'short_label',
    ];

    protected $casts = [
        'is_war_log_public' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(CocAccount::class, 'clan_tag', 'tag');
    }
    public function rotationsAsMain()
    {
        return $this->hasMany(CocWarRotation::class, 'main_clan_id');
    }

    public function rotationsAsFodder()
    {
        return $this->hasMany(CocWarRotation::class, 'fodder_clan_id');
    }

    public function getDisplayLabelAttribute(): string
    {
        return $this->short_label ? "{$this->short_label} ({$this->name})" : $this->name;
    }
}