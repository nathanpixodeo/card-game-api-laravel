<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeckController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh-token', [AuthController::class, 'refreshToken']);

    Route::get('/deck/new', [DeckController::class, 'newDeck']);
    Route::get('/deck/{id}', [DeckController::class, 'getDeck']);
    Route::delete('/deck/{id}', [DeckController::class, 'removeDeck']);
    Route::get('/deck/{id}/draw', [DeckController::class, 'draw']);
});
