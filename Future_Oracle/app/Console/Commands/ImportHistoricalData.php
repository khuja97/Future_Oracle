<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BallDontLieService;
use App\Services\StatsCalculator;
use App\Services\PredictionEngine;
use App\Models\Game;
use App\Models\TeamStat;
use App\Models\Prediction;

class ImportHistoricalData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:historical {season : The year the season started (e.g. 2023)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import past games, run Prediction Engine, and immediately backtest against actual score.';

    /**
     * Execute the console command.
     */
    public function handle(BallDontLieService $bdlService, StatsCalculator $calculator, PredictionEngine $engine)
    {
        $season = $this->argument('season');
        $this->info("Starting Historical Backtest for {$season} season...");

        // Получаем первую страницу матчей
        $response = $bdlService->fetchGamesBySeason($season, 1);
        
        if (empty($response['data'])) {
            $this->error("No games found for season {$season}");
            return;
        }

        $games = $response['data'];
        $this->info("Found games on first page: " . count($games));

        $correct = 0;
        $wrong = 0;
        $teamAverages = []; // ['team_id' => ['scored' => [], 'allowed' => []]]
        
        // Reverse array because BallDontLie returns newest first, and we need chronological order for backtesting!
        // Actually, we should sort by date to be safe.
        usort($games, function($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        foreach ($games as $gameData) {
            // Пропускаем незавершенные матчи на всякий случай
            if ($gameData['status'] !== 'Final') {
                continue;
            }

            $homeTeamId = $gameData['home_team']['id'];
            $awayTeamId = $gameData['visitor_team']['id'];
            $homeScore = $gameData['home_team_score'];
            $awayScore = $gameData['visitor_team_score'];
            
            $this->info("Processing Game ID {$gameData['id']}: {$gameData['home_team']['name']} vs {$gameData['visitor_team']['name']}");

            // 1. Получаем Box Score
            // Внимание: Лимит бесплатного API - 60 запросов в минуту!
            // Добавляем sleep чтобы не поймать 429 Too Many Requests
            sleep(1);
            
            $statsData = $bdlService->fetchStats($gameData['id']);
            
            if (empty($statsData)) {
                $this->warn("No stats found for game {$gameData['id']} - using simplified fallback logic.");
                
                // Get historical averages, fallback to 110 if first game
                $homeAvgScored = empty($teamAverages[$homeTeamId]['scored']) ? 110.0 : array_sum($teamAverages[$homeTeamId]['scored']) / count($teamAverages[$homeTeamId]['scored']);
                $homeAvgAllowed = empty($teamAverages[$homeTeamId]['allowed']) ? 110.0 : array_sum($teamAverages[$homeTeamId]['allowed']) / count($teamAverages[$homeTeamId]['allowed']);
                
                $awayAvgScored = empty($teamAverages[$awayTeamId]['scored']) ? 110.0 : array_sum($teamAverages[$awayTeamId]['scored']) / count($teamAverages[$awayTeamId]['scored']);
                $awayAvgAllowed = empty($teamAverages[$awayTeamId]['allowed']) ? 110.0 : array_sum($teamAverages[$awayTeamId]['allowed']) / count($teamAverages[$awayTeamId]['allowed']);

                $advancedStats = $calculator->calculateFromBasicScore($homeAvgScored, $homeAvgAllowed, $awayAvgScored, $awayAvgAllowed);
            } else {
                // 2. Считаем продвинутую стату
                $advancedStats = $calculator->calculateFromBoxScore($statsData, $homeTeamId, $awayTeamId);
            }

            // Имитируем получение "текущей" статы (в реальном скрипте мы бы брали из базы)
            // Но для бэктеста мы создаем фейковые TeamStat объекты прямо из расчетов этого матча
            $homeStat = new TeamStat([
                'team_id' => $homeTeamId,
                'season' => $season,
                'games_played' => 40,
                'pace' => $advancedStats['home']['pace'],
                'ortg' => $advancedStats['home']['ortg'],
                'drtg' => $advancedStats['home']['drtg'],
                'avg_total' => 220.0,
                'last5_avg_total' => 220.0,
                'stddev_total' => 10.0,
            ]);

            $awayStat = new TeamStat([
                'team_id' => $awayTeamId,
                'season' => $season,
                'games_played' => 40,
                'pace' => $advancedStats['away']['pace'],
                'ortg' => $advancedStats['away']['ortg'],
                'drtg' => $advancedStats['away']['drtg'],
                'avg_total' => 220.0,
                'last5_avg_total' => 220.0,
                'stddev_total' => 10.0,
            ]);

            // 3. Запускаем PredictionEngine
            // Линию букмекера для прошлого года мы не знаем, ставим среднюю 225.5
            $dummyMainLine = 225.5; 
            
            $predictionArray = $engine->generatePrediction($homeStat, $awayStat, $dummyMainLine);
            $predictedTotal = $predictionArray['predicted_total'];
            $actualTotal = $homeScore + $awayScore;

            // 4. Оцениваем сразу
            $diff = abs($predictedTotal - $actualTotal);
            $wasCorrect = null;

            if ($actualTotal > $dummyMainLine) {
                $wasCorrect = ($predictionArray['direction'] === 'over');
            } elseif ($actualTotal < $dummyMainLine) {
                $wasCorrect = ($predictionArray['direction'] === 'under');
            }

            $directionText = strtoupper($predictionArray['direction']); // 'OVER' или 'UNDER'

            if ($wasCorrect === true) {
                $correct++;
                $this->info("✅ Bet {$directionText} (Pred: {$predictedTotal}) | Actual: {$actualTotal} | Line: {$dummyMainLine}");
            } elseif ($wasCorrect === false) {
                $wrong++;
                $this->error("❌ Bet {$directionText} (Pred: {$predictedTotal}) | Actual: {$actualTotal} | Line: {$dummyMainLine}");
            } else {
                $this->warn("➖ Push {$directionText} (Pred: {$predictedTotal}) | Actual: {$actualTotal} | Line: {$dummyMainLine}");
            }

            // Записываем результат матча в историю для будущих прогнозов
            $teamAverages[$homeTeamId]['scored'][] = $homeScore;
            $teamAverages[$homeTeamId]['allowed'][] = $awayScore;
            
            $teamAverages[$awayTeamId]['scored'][] = $awayScore;
            $teamAverages[$awayTeamId]['allowed'][] = $homeScore;
        }

        $this->info("=== BACKTEST COMPLETED ===");
        $this->info("Correct: {$correct}");
        $this->info("Wrong: {$wrong}");
    }
}
