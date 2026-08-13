<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use App\Models\RawApiData;
use App\Models\Source;

class BallDontLieService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected Source $source;

    public function __construct()
    {
        $this->baseUrl = config('services.balldontlie.base_url', 'https://api.balldontlie.io/v1');
        $this->apiKey = config('services.balldontlie.key', '');
        
        // Кэшируем или находим источник в БД
        $this->source = Source::firstOrCreate(
            ['name' => 'balldontlie'], 
            ['type' => 'api', 'base_url' => $this->baseUrl]
        );
    }

    /**
     * Получить матчи за определенную дату (формат YYYY-MM-DD)
     */
    public function fetchGames(string $date)
    {
        $response = Http::withHeader('Authorization', $this->apiKey)
            ->get("{$this->baseUrl}/games", [
                'dates[]' => $date
            ]);

        $this->logRawData('/games', ['dates[]' => $date], $response->json());
        
        return $response->json('data');
    }

    public function fetchUpcomingGames(string $startDate)
    {
        $allGames = [];
        $cursor = null;
        
        do {
            $params = [
                'start_date' => $startDate,
                'per_page' => 100
            ];
            
            if ($cursor) {
                $params['cursor'] = $cursor;
            }
            
            $response = Http::withHeader('Authorization', $this->apiKey)
                ->get("{$this->baseUrl}/games", $params);
            
            $json = $response->json();
            
            $this->logRawData('/games_upcoming', $params, $json);
            
            if (isset($json['data']) && is_array($json['data'])) {
                $allGames = array_merge($allGames, $json['data']);
            }
            
            $cursor = $json['meta']['next_cursor'] ?? null;
            
            // Немного ждем, чтобы не превысить лимит (30 req / min)
            if ($cursor) {
                usleep(500000); // 0.5s
            }
            
        } while ($cursor);
        
        return $allGames;
    }

    /**
     * Получить матчи за целый сезон. API возвращает пагинацию.
     */
    public function fetchGamesBySeason(int $season, int $page = 1)
    {
        $response = Http::withHeader('Authorization', $this->apiKey)
            ->get("{$this->baseUrl}/games", [
                'seasons[]' => $season,
                'per_page' => 100,
                'cursor' => $page // В V1 используется cursor, либо просто page (если cursor-based pagination)
            ]);

        $this->logRawData('/games_historical', ['seasons[]' => $season, 'cursor' => $page], $response->json());
        
        return $response->json();
    }

    /**
     * Получить статистику всех игроков за конкретный матч (Box Score)
     */
    public function fetchStats(int $gameId)
    {
        $response = Http::withHeader('Authorization', $this->apiKey)
            ->get("{$this->baseUrl}/stats", [
                'game_ids' => [$gameId],
                'per_page' => 100 // Чтобы поместились все игроки обеих команд
            ]);

        $this->logRawData('/stats', ['game_ids' => [$gameId]], $response->json());
        
        return $response->json('data');
    }

    protected function logRawData(string $endpoint, array $params, ?array $response)
    {
        RawApiData::create([
            'source_id' => $this->source->id,
            'endpoint' => $endpoint,
            'request_params' => $params,
            'response_json' => $response ?? [],
            'data_type' => 'json',
            'fetched_at' => now(),
        ]);
    }
}
