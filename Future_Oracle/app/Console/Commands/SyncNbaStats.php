<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Team;
use App\Models\TeamStat;
use App\Services\NbaApiService;

class SyncNbaStats extends Command
{
    protected $signature = 'sync:nbastats';
    protected $description = 'Sync advanced team stats from Python Microservice';

    public function handle(NbaApiService $nbaApi)
    {
        $this->info('Starting Advanced Stats sync from Python Microservice...');
        
        $teams = Team::all();
        if ($teams->isEmpty()) {
            $this->error('No teams found in DB. Run sync:balldontlie first.');
            return;
        }

        foreach ($teams as $team) {
            $this->info("Fetching stats for {$team->name} (Abbr: {$team->abbreviation})...");
            
            // Запрашиваем микросервис (он обратится к NBA API)
            $stats = $nbaApi->getAdvancedStats($team->abbreviation);
            
            if ($stats) {
                // Сохраняем реальную статистику в БД
                TeamStat::updateOrCreate(
                    ['team_id' => $team->id, 'season' => date('Y')],
                    [
                        'games_played' => 82, // Будет динамически браться в будущем
                        'pace' => $stats['pace'],
                        'ortg' => $stats['ortg'],
                        'drtg' => $stats['drtg'],
                        // Dummy defaults for required DB fields
                        'avg_points_scored' => ($stats['ortg'] * $stats['pace']) / 100,
                        'avg_points_allowed' => ($stats['drtg'] * $stats['pace']) / 100,
                        'avg_total' => (($stats['ortg'] + $stats['drtg']) * $stats['pace']) / 100,
                        'last5_avg_total' => (($stats['ortg'] + $stats['drtg']) * $stats['pace']) / 100,
                        'stddev_total' => 10.5,
                        'computed_at' => now(),
                    ]
                );
                $this->line("<info>✓</info> Saved stats for {$team->abbreviation}: ORtg={$stats['ortg']}, Pace={$stats['pace']}");
            } else {
                $this->error("Failed to fetch stats for {$team->abbreviation}. Is the Python service running?");
            }
        }
        
        $this->info('Advanced Stats sync complete!');
    }
}
