<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Objective extends Model
{
    protected $fillable = ['title', 'description', 'year', 'quarter', 'status'];

    public function themes(): HasMany
    {
        return $this->hasMany(Theme::class);
    }

    // "2026 Q3" / "2027 Full year"
    public function getPeriodAttribute(): string
    {
        return $this->year . ' ' . $this->quarter;
    }

    // Work items rolled up from every theme aligned to this objective.
    public function getItemsTotalAttribute(): int
    {
        return $this->themes->sum(fn ($theme) => $theme->items->count());
    }

    public function getItemsDoneAttribute(): int
    {
        return $this->themes->sum(fn ($theme) => $theme->items->where('status', 'Done')->count());
    }

    public function getProgressPercentAttribute(): int
    {
        return $this->items_total > 0
            ? (int) round($this->items_done / $this->items_total * 100)
            : 0;
    }
}