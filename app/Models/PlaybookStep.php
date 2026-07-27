<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaybookStep extends Model
{
    protected $fillable = ['playbook_id', 'title', 'due_in_days', 'priority', 'position'];

    public function playbook(): BelongsTo
    {
        return $this->belongsTo(Playbook::class);
    }

    // "Due in 3d"
    public function getDueLabelAttribute(): string
    {
        return "Due in {$this->due_in_days}d";
    }
}