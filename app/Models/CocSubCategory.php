<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CocSubCategory extends Model
{
    protected $table = 'coc_sub_categories';

    protected $fillable = [
        'slug',
        'name',
        'parent_category',
        'is_defense',
        'sort_order',
        'description',
    ];

    protected $casts = [
        'is_defense' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function definitions(): HasMany
    {
        return $this->hasMany(CocItemDefinition::class, 'coc_sub_category_id');
    }
}