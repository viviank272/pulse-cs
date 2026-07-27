<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playbook extends Model
{
    protected $fillable = ['name', 'description', 'trigger', 'status'];

    public function steps(): HasMany
    {
        return $this->hasMany(PlaybookStep::class)->orderBy('position');
    }
}