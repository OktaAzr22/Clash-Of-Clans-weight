<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocWarRotation extends Model
{
    protected $fillable = [
        'cycle_number',
        'round_number',
        'main_clan_id',
        'planned_fodder_clan_id',
        'fodder_clan_id',
        'opponent_tag',
        'opponent_name',
        'war_date',
        'status',
        'match_status',
        'is_verified',
        'team_size',
        'preparation_start_time',
        'start_time',
        'end_time',
        'main_stars',
        'opponent_stars',
        'main_destruction',
        'opponent_destruction',
        'result',
        'source',
        'notes',
    ];

    protected $casts = [
        'war_date' => 'date',
        'is_verified' => 'boolean',
        'preparation_start_time' => 'datetime',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function mainClan(): BelongsTo
    {
        return $this->belongsTo(CocClan::class, 'main_clan_id');
    }

    public function plannedFodderClan(): BelongsTo
    {
        return $this->belongsTo(CocClan::class, 'planned_fodder_clan_id');
    }

    public function fodderClan(): BelongsTo
    {
        return $this->belongsTo(CocClan::class, 'fodder_clan_id');
    }
}