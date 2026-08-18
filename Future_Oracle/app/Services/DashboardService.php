<?php

namespace App\Services;

use App\Models\Prediction;
use App\Models\RawApiData;

class DashboardService
{
    public function getDashboardGames(bool $isGuest)
    {
        $predictions = Prediction::with(['game.homeTeam', 'game.awayTeam', 'game.odds'])
            ->join('games', 'predictions.game_id', '=', 'games.id')
            ->orderBy('games.scheduled_at', 'asc')
            ->select('predictions.*')
            ->get();

        if ($isGuest) {
            $globalIndex = 0;
            $predictions->each(function ($prediction) use (&$globalIndex) {
                if ($globalIndex >= 3) {
                    $prediction->predicted_total = null;
                    $prediction->direction = null;
                    $prediction->confidence = null;
                    $prediction->risk_score = null;
                    $prediction->risk_level = null;
                    $prediction->factor_scores = null;
                    $prediction->arguments_for = null;
                    $prediction->arguments_against = null;
                    $prediction->risk_reasons = null;
                }
                $prediction->is_locked = ($globalIndex >= 3);
                $globalIndex++;
            });
        }
        
        return $predictions;
    }

    public function getDashboardStats()
    {
        $totalEvaluated = Prediction::whereNotNull('evaluated_at')->count();
        $correct = Prediction::where('was_correct', true)->count();
        return [
            'total_evaluated' => $totalEvaluated,
            'correct' => $correct,
            'accuracy' => $totalEvaluated > 0 ? round(($correct / $totalEvaluated) * 100) : 0,
            'last_sync' => RawApiData::max('fetched_at'),
        ];
    }
}
