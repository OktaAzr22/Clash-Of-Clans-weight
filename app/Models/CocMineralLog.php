<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocMineralLog extends Model
{
    protected $fillable = [
        'coc_account_id',
        'town_hall_level',
        'old_mineral_ge',
        'new_mineral_ge',
        'diff_ge',
        'old_mineral_de',
        'new_mineral_de',
        'diff_de',
        'upgrade_notes',
        'conclusion',
    ];

    protected $casts = [
        'town_hall_level' => 'integer',
        'old_mineral_ge'  => 'integer',
        'new_mineral_ge'  => 'integer',
        'diff_ge'         => 'integer',
        'old_mineral_de'  => 'integer',
        'new_mineral_de'  => 'integer',
        'diff_de'         => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(CocAccount::class, 'coc_account_id');
    }
}