<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Release extends Model
{
    protected $fillable = ['name', 'description', 'target_date', 'released_on', 'status'];

    protected $casts = [
        'target_date' => 'date',
        'released_on' => 'date',
    ];

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BacklogItem::class);
    }

    public function getItemsDoneAttribute(): int
    {
        return $this->items->where('status', 'Done')->count();
    }

    public function getItemsTotalAttribute(): int
    {
        return $this->items->count();
    }

    public function getProgressPercentAttribute(): int
    {
        return $this->items_total > 0
            ? (int) round($this->items_done / $this->items_total * 100)
            : 0;
    }
}