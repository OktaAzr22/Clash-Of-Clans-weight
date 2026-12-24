<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CocItemDefinition extends Model
{
    protected $table = 'coc_item_definitions';

    protected $fillable = [
        'item_code',
        'item_name',
        'category',
        'coc_sub_category_id',
    ];

    protected $casts = [
        'item_code' => 'integer',
        'coc_sub_category_id' => 'integer',
    ];

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(CocSubCategory::class, 'coc_sub_category_id');
    }
}