<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    protected $fillable = [
        'title', 'description', 'account_id', 'assignee_id', 'status', 'priority', 'due_date',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    // "in 3d" / "10d ago" / "today", same convention as account renewals.
    public function getDueLabelAttribute(): string
    {
        if (! $this->due_date) {
            return '—';
        }

        $days = (int) now()->startOfDay()->diffInDays($this->due_date->startOfDay(), false);

        if ($days === 0) {
            return 'today';
        }

        return $days > 0 ? "in {$days}d" : abs($days) . 'd ago';
    }
}