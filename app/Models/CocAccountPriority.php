<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocAccountPriority extends Model
{
    protected $fillable = [
        'coc_account_id',
        'item_code',
        'target_level',
    ];

    protected $casts = [
        'target_level' => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(CocAccount::class, 'coc_account_id');
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(CocItemDefinition::class, 'item_code', 'item_code');
    }
}