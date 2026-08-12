<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Source extends Model
{
    protected $guarded = [];

    protected $casts = [
        'last_fetched_at' => 'datetime',
    ];

    public function games()
    {
        return $this->hasMany(Game::class);
    }
}
