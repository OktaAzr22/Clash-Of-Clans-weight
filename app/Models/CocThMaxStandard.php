<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocThMaxStandard extends Model
{
    protected $fillable = [
        'town_hall_level',
        'item_code',
        'max_count',
        'max_level',
        'is_verified',
    ];

    protected $casts = [
        'town_hall_level' => 'integer',
        'max_count'       => 'integer',
        'max_level'       => 'integer',
        'is_verified'     => 'boolean',
    ];

    public function definition(): BelongsTo
    {
        return $this->belongsTo(CocItemDefinition::class, 'item_code', 'item_code');
    }
}