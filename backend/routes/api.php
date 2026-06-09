<?php

use App\Http\Controllers\Api\V1\QuizzController;
use App\Http\Controllers\Api\V1\RoundController;
use App\Http\Controllers\Api\V1\ThemeController;
use App\Http\Controllers\Api\V1\QuestionController;
use App\Http\Controllers\Api\V1\PlayerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::prefix('v1')->group(function () {
        Route::apiResource('quizzs', QuizzController::class);
        Route::apiResource('rounds', RoundController::class);
        Route::apiResource('themes', ThemeController::class);
        Route::apiResource('questions', QuestionController::class);
        Route::apiResource('players', PlayerController::class);
        Route::patch('/players/{id}/points', [PlayerController::class, 'updatePoints']);
    });
});

Route::get('/test', function () {
    return ["message" => "Subete o hakai suru !"];
});

require __DIR__ . '/auth.php';
