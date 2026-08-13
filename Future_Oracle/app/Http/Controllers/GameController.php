<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index(Request $request)
    {
        $predictions = Prediction::with(['game.homeTeam', 'game.awayTeam'])
            ->join('games', 'predictions.game_id', '=', 'games.id')
            ->orderBy('games.scheduled_at', 'asc')
            ->select('predictions.*')
            ->get();

        $isGuest = auth('sanctum')->guest();

        // Если гость, затираем прогнозы для всех карточек после 3-й
        if ($isGuest) {
            $predictions->each(function ($prediction, $index) {
                if ($index >= 3) {
                    $prediction->predicted_total = null;
                    $prediction->direction = null;
                    $prediction->confidence = null;
                    $prediction->risk_score = null;
                    $prediction->risk_level = null;
                    $prediction->factor_scores = null;
                }
                // Флаг, чтобы фронтенд знал, что карточка заблокирована
                $prediction->is_locked = ($index >= 3);
            });
        }

        return response()->json($predictions);
    }
}
