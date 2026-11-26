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
    ];

    protected $casts = [
        'town_hall_level' => 'integer',
        'builder_hall_level' => 'integer',
        'source_timestamp' => 'integer',
        'last_synced_at' => 'datetime',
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
}