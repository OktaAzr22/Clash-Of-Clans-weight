<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocAccountItem extends Model
{
    protected $table = 'coc_account_items';

    protected $fillable = [
        'coc_account_id',
        'category',
        'item_code',
        'item_name',
        'total_count',
        'max_level',
        'levels_detail',
    ];

    protected $casts = [
        'item_code' => 'integer',
        'total_count' => 'integer',
        'max_level' => 'integer',
        'levels_detail' => 'array',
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