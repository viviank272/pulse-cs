<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = [
        'title', 'detail', 'account_id', 'severity', 'status', 'tag',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    // Anything still needing attention.
    public function scopeOpen($query)
    {
        return $query->where('status', 'Open');
    }
}