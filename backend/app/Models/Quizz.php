<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quizz extends Model
{
    protected $fillable = [
        'title',
        'status',
    ];

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class, 'quizz_id');
    }
}
