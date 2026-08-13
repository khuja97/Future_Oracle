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
            
            // In a full production environment, we would fetch fresh TeamStats here.
            // For now, we will mock the TeamStat based on standard league averages 
            // since we do not have full historical BoxScores in the local database yet.
            $homeStat = new TeamStat([
                'team_id' => $game->home_team_id,
                'season' => date('Y'),
                'games_played' => 40,
                'pace' => 100.5,
                'ortg' => 115.0,
                'drtg' => 114.0,
                'avg_total' => 225.0,
                'last5_avg_total' => 226.0,
                'stddev_total' => 10.5,
            ]);

            $awayStat = new TeamStat([
                'team_id' => $game->away_team_id,
                'season' => date('Y'),
                'games_played' => 40,
                'pace' => 99.0,
                'ortg' => 112.0,
                'drtg' => 110.0,
                'avg_total' => 220.0,
                'last5_avg_total' => 222.0,
                'stddev_total' => 9.5,
            ]);
            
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
                    'was_correct' => null // Пока игра не завершена
                ]
            );
        }

        $this->info('Predictions generated successfully.');
    }
}
