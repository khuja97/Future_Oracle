<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class GameController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    public function index(Request $request)
    {
        $isGuest = auth('sanctum')->guest();
        $predictions = $this->dashboardService->getDashboardGames($isGuest);
        
        $stats = $this->dashboardService->getDashboardStats();
        $stats['total_upcoming'] = $predictions->count();

        return response()->json([
            'data' => $predictions,
            'meta' => $stats
        ]);
    }

    public function showSeoPage($id = null)
    {
        $seo = [
            'title' => 'Future Oracle - AI NBA Predictions',
            'description' => 'Predictive analytics for NBA games using machine learning. Get accurate totals and odds analysis.',
        ];

        if ($id) {
            $prediction = Prediction::with(['game.homeTeam', 'game.awayTeam'])->find($id);
            if ($prediction && $prediction->game) {
                $home = $prediction->game->homeTeam->abbreviation ?? 'Home';
                $away = $prediction->game->awayTeam->abbreviation ?? 'Away';
                $date = \Carbon\Carbon::parse($prediction->game->scheduled_at)->format('M d, Y');
                
                $seo['title'] = "$home vs $away Prediction - $date | Future Oracle";
                $seo['description'] = "AI prediction for NBA game $home vs $away on $date. See the calculated totals, risk level and factors.";
            }
        }

        return view('app', compact('seo'));
    }
}
