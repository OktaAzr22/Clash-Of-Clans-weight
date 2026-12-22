<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocThTierRequirement extends Model
{
    public const TIER_ROSTER = 'roster';
    public const TIER_STANDAR = 'standar';

    protected $fillable = [
        'town_hall_level',
        'tier',
        'item_code',
        'min_level',
    ];

    protected $casts = [
        'town_hall_level' => 'integer',
        'item_code' => 'integer',
        'min_level' => 'integer',
    ];

    public function definition(): BelongsTo
    {
        return $this->belongsTo(CocItemDefinition::class, 'item_code', 'item_code')
            ->where('category', 'buildings');
    }
}