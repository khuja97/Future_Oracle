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
}
