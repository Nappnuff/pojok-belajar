<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'grounded' => 'boolean',
            'top_score' => 'float',
        ];
    }
}
