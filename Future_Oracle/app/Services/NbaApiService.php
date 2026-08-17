<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NbaApiService
{
    protected string $baseUrl;
    protected string $secretKey;

    public function __construct()
    {
        $this->baseUrl = config('services.nba_analytics.base_url', 'http://127.0.0.1:8001/api/v1');
        $this->secretKey = config('services.nba_analytics.secret', 'default_dev_secret_123');
    }

    /**
     * Получить продвинутую статистику команды (ORtg, DRtg, Pace)
     */
    public function getAdvancedStats(string $teamAbbr): ?array
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->secretKey
            ])->timeout(10)->get("{$this->baseUrl}/teams/{$teamAbbr}/advanced");

            if ($response->successful()) {
                return $response->json();
            }

            Log::error("NBA Analytics Error: " . $response->body());
        } catch (\Exception $e) {
            Log::error("Failed to connect to NBA Analytics service: " . $e->getMessage());
        }

        return null;
    }
}
