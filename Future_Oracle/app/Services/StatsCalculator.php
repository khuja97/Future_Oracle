<?php

namespace App\Services;

class StatsCalculator
{
    /**
     * Fallback (Упрощенный режим): Вычисляет базовую статистику, если Box Score недоступен.
     */
    public function calculateFromBasicScore(float $homeAvgScored, float $homeAvgAllowed, float $awayAvgScored, float $awayAvgAllowed): array
    {
        $fallbackPace = 100.0; // Средний темп лиги
        
        return [
            'home' => [
                'points_scored' => $homeAvgScored,
                'points_allowed' => $homeAvgAllowed,
                'possessions' => $fallbackPace,
                'ortg' => $homeAvgScored, 
                'drtg' => $homeAvgAllowed,
                'pace' => $fallbackPace,
            ],
            'away' => [
                'points_scored' => $awayAvgScored,
                'points_allowed' => $awayAvgAllowed,
                'possessions' => $fallbackPace,
                'ortg' => $awayAvgScored,
                'drtg' => $awayAvgAllowed,
                'pace' => $fallbackPace,
            ],
        ];
    }

    /**
     * Вычисляет продвинутую статистику (ORtg, DRtg, Pace) на основе сырых данных (Box Score).
     *
     * @param array $playerStats Массив статистики игроков из BallDontLie API (/stats)
     * @param int $homeTeamId Внутренний ID (или API ID) домашней команды
     * @param int $awayTeamId Внутренний ID (или API ID) гостевой команды
     * @return array Массив с результатами для обеих команд
     */
    public function calculateFromBoxScore(array $playerStats, int $homeTeamId, int $awayTeamId): array
    {
        $home = $this->getEmptyStats();
        $away = $this->getEmptyStats();

        // 1. Агрегируем индивидуальную статистику игроков в командную
        foreach ($playerStats as $stat) {
            $teamId = $stat['team']['id'];
            
            // Пропускаем игроков, которые не выходили на паркет
            if (empty($stat['min']) || $stat['min'] === '00:00' || $stat['min'] === '0') {
                continue;
            }

            if ($teamId === $homeTeamId) {
                $this->addPlayerStatsToTeam($home, $stat);
            } elseif ($teamId === $awayTeamId) {
                $this->addPlayerStatsToTeam($away, $stat);
            }
        }

        // 2. Рассчитываем Possessions (владения)
        // Формула: Possessions = FGA + 0.44 * FTA - ORB + TOV
        $homePossessions = $this->calculatePossessions($home);
        $awayPossessions = $this->calculatePossessions($away);

        // 3. Рассчитываем продвинутые метрики
        $homeMetrics = $this->calculateAdvancedMetrics($home, $homePossessions, $away['pts']);
        $awayMetrics = $this->calculateAdvancedMetrics($away, $awayPossessions, $home['pts']);

        return [
            'home' => $homeMetrics,
            'away' => $awayMetrics,
        ];
    }

    /**
     * Возвращает базовый массив счетчиков.
     */
    protected function getEmptyStats(): array
    {
        return [
            'pts' => 0,      // Очки
            'fga' => 0,      // Броски с игры (попытки)
            'fta' => 0,      // Штрафные (попытки)
            'oreb' => 0,     // Подборы в нападении
            'turnover' => 0, // Потери
        ];
    }

    /**
     * Добавляет статистику одного игрока в общую копилку команды.
     */
    protected function addPlayerStatsToTeam(array &$teamStats, array $playerStat): void
    {
        $teamStats['pts'] += (int) ($playerStat['pts'] ?? 0);
        $teamStats['fga'] += (int) ($playerStat['fga'] ?? 0);
        $teamStats['fta'] += (int) ($playerStat['fta'] ?? 0);
        $teamStats['oreb'] += (int) ($playerStat['oreb'] ?? 0);
        $teamStats['turnover'] += (int) ($playerStat['turnover'] ?? 0);
    }

    /**
     * Считает количество владений по формуле.
     */
    protected function calculatePossessions(array $teamStats): float
    {
        return $teamStats['fga'] + (0.44 * $teamStats['fta']) - $teamStats['oreb'] + $teamStats['turnover'];
    }

    /**
     * Высчитывает финальные ORtg, DRtg и Pace.
     */
    protected function calculateAdvancedMetrics(array $teamStats, float $possessions, int $pointsAllowed): array
    {
        // Edge case: защита от деления на ноль, если матч не игрался или данные пустые
        if ($possessions <= 0) {
            return [
                'points_scored' => $teamStats['pts'],
                'points_allowed' => $pointsAllowed,
                'possessions' => 0,
                'ortg' => 0,
                'drtg' => 0,
                'pace' => 0,
            ];
        }

        return [
            'points_scored' => $teamStats['pts'],
            'points_allowed' => $pointsAllowed,
            'possessions' => round($possessions, 2),
            
            // ORtg = (Очки / Владения) * 100
            'ortg' => round(($teamStats['pts'] / $possessions) * 100, 2),
            
            // DRtg = (Пропущенные Очки / Владения) * 100
            'drtg' => round(($pointsAllowed / $possessions) * 100, 2),
            
            // Pace = Владения (в рамках 48 минут)
            'pace' => round($possessions, 2), 
        ];
    }
}
