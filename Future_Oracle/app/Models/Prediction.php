<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prediction extends Model
{
    protected $guarded = [];

    protected $casts = [
        'risk_reasons' => 'array',
        'arguments_for' => 'array',
        'arguments_against' => 'array',
        'factor_scores' => 'array',
        'filtered_lines' => 'array',
        'error_analysis' => 'array',
        'evaluated_at' => 'datetime',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function history()
    {
        return $this->hasMany(PredictionHistory::class);
    }
}
