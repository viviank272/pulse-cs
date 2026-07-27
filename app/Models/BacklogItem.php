<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BacklogItem extends Model
{
    protected $fillable = [
        'type', 'title', 'description', 'acceptance_criteria',
        'status', 'priority', 'points', 'tags', 'due_date', 'parent_id',
        'sprint_id', 'theme_id', 'release_id', 'assignee_id',
    ];

    protected $casts = [
        'tags' => 'array',
        'due_date' => 'date',
    ];

    // An epic or feature owns child items.
    public function parent(): BelongsTo
    {
        return $this->belongsTo(BacklogItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(BacklogItem::class, 'parent_id');
    }

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    // Not yet assigned to any sprint.
    public function scopeUnassigned($query)
    {
        return $query->whereNull('sprint_id');
    }
    // Anything not finished or abandoned still counts as work in the backlog.
    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', ['Done', 'Cancelled']);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    // Days since creation — used by the backlog aging report.
    public function getAgeInDaysAttribute(): int
    {
        return (int) $this->created_at->startOfDay()->diffInDays(now()->startOfDay());
    }
}