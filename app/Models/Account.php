<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'name', 'industry', 'employees', 'status', 'health', 'region', 'arr', 'renewal_date',
    ];

    protected $casts = [
        'renewal_date' => 'date',
    ];

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    // "in 14d" / "38d ago" / "today", computed from the date so it never goes stale.
    public function getRenewalLabelAttribute(): string
    {
        if (! $this->renewal_date) {
            return '—';
        }

        $days = (int) now()->startOfDay()->diffInDays($this->renewal_date->startOfDay(), false);

        if ($days === 0) {
            return 'today';
        }

        return $days > 0 ? "in {$days}d" : abs($days) . 'd ago';
    }

    // 420000 -> "$420K"
    public function getArrLabelAttribute(): string
    {
        return '$' . round($this->arr / 1000) . 'K';
    }

    // 2200 -> "2,200"
    public function getEmployeesLabelAttribute(): string
    {
        return number_format($this->employees);
    }
}