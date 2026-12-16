<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Theme extends Model
{
    protected $fillable = [
        'round_id',
        'title',
        'order',
        'status',
    ];

    public function round() : BelongsTo
    {
        return $this->belongsTo(Round::class, 'round_id');
    }

    public function questions() : HasMany
    {
        return $this->hasMany(Question::class, 'theme_id');
    }
}
