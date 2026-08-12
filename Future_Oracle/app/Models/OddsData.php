<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OddsData extends Model
{
    protected $guarded = [];

    protected $casts = [
        'fetched_at' => 'datetime',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }
}
