<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['weak' => 'array'];
    }
}
