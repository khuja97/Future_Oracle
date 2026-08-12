<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerImpact extends Model
{
    protected $guarded = [];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }
}
