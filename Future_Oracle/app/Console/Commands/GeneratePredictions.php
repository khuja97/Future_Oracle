<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PredictionEngine;
use App\Models\Game;
use App\Models\TeamStat;
use App\Models\Prediction;

class GeneratePredictions extends Command
{
    protected $signature = 'predictions:generate';
    protected $description = 'Generate totals predictions for scheduled upcoming games';

    public function handle(PredictionEngine $engine)
    {
        $this->info('Starting Prediction Engine for upcoming games...');
        
        // Find upcoming scheduled games that don't have predictions yet, or update them
        $upcomingGames = Game::where('status', 'scheduled')->get();

        if ($upcomingGames->isEmpty()) {
            $this->info('No upcoming games found. Try running sync:balldontlie first.');
            return;
        }

        $this->info("Found {$upcomingGames->count()} scheduled games. Generating predictions...");

        foreach ($upcomingGames as $game) {
            $this->info("Predicting: {$game->homeTeam->abbreviation} vs {$game->awayTeam->abbreviation} ({$game->scheduled_at})");
            
            // Fetch fresh TeamStats from the database
            $homeStat = TeamStat::where('team_id', $game->home_team_id)->latest()->first();
            $awayStat = TeamStat::where('team_id', $game->away_team_id)->latest()->first();

            if (!$homeStat || !$awayStat) {
                $this->warn("No stats for {$game->homeTeam->abbreviation} or {$game->awayTeam->abbreviation}. Run php artisan sync:nbastats first!");
                continue;
            }
            
            // Получаем основную линию от букмекера. Временно заглушка 225.5
            $mainLine = 225.5; 
            
            $predictionData = $engine->generatePrediction($homeStat, $awayStat, $mainLine);
            
            // Сохраняем прогноз в БД
            Prediction::updateOrCreate(
                ['game_id' => $game->id],
                [
                    'predicted_total' => $predictionData['predicted_total'],
                    'main_line' => $mainLine,
                    'direction' => $predictionData['direction'],
                    'confidence' => $predictionData['confidence'],
                    'risk_score' => $predictionData['risk_score'],
                    'risk_level' => strtolower($predictionData['risk_level']),
                    'factor_scores' => $predictionData['factor_scores'],
                    'risk_reasons' => $predictionData['risk_reasons'],
                    'arguments_for' => $predictionData['arguments_for'],
                    'arguments_against' => $predictionData['arguments_against'],
                    'was_correct' => null // Пока игра не завершена
                ]
            );
        }

        $this->info('Predictions generated successfully.');
    }
}
