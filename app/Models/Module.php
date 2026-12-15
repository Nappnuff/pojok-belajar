<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['approved' => 'boolean'];
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(Chunk::class);
    }
}
