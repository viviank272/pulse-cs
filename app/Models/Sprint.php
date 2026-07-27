<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sprint extends Model
{
    protected $fillable = [
        'name', 'goal', 'start_date', 'end_date', 'capacity', 'status',
        'review_summary', 'demo_notes', 'stakeholder_feedback',
        'retro_went_well', 'retro_to_improve', 'retro_action_items',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(BacklogItem::class);
    }

    // "Jul 13 – Jul 24"
    public function getDateRangeAttribute(): string
    {
        return $this->start_date->format('M j') . ' – ' . $this->end_date->format('M j');
    }

    // Every points figure on the page is derived from the items in the sprint.
    public function getPlannedPointsAttribute(): int
    {
        return (int) $this->items->sum('points');
    }

    public function getCompletedPointsAttribute(): int
    {
        return (int) $this->items->where('status', 'Done')->sum('points');
    }

    public function getProgressPercentAttribute(): int
    {
        return $this->planned_points > 0
            ? (int) round($this->completed_points / $this->planned_points * 100)
            : 0;
    }

    public function getCapacityPercentAttribute(): int
    {
        return $this->capacity > 0
            ? (int) round($this->planned_points / $this->capacity * 100)
            : 0;
    }
}