<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Game extends Model
{
    protected $guarded = [];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    public function homeTeam()
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam()
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public function odds()
    {
        return $this->hasMany(OddsData::class);
    }

    public function prediction()
    {
        return $this->hasOne(Prediction::class);
    }
}
