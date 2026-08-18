<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\GameController;

Route::get('/match/{id}', [GameController::class, 'showSeoPage']);

// Catch-all route for the React SPA
Route::get('/{any}', [GameController::class, 'showSeoPage'])->where('any', '.*');
