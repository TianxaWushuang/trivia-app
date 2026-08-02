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
        // Custom route for updating player points
        Route::patch('/players/{id}/points', [PlayerController::class, 'updatePoints']);
        // Custom route for restoring
        Route::patch('/questions/{id}/restore', [QuestionController::class, 'restore']);
        Route::patch('/quizzs/{id}/restore', [QuizzController::class, 'restore']);
        Route::patch('/rounds/{id}/restore', [RoundController::class, 'restore']);
        Route::patch('/themes/{id}/restore', [ThemeController::class, 'restore']);

        //Default resource routes for CRUD operations
        Route::apiResource('players', PlayerController::class);
        Route::apiResource('questions', QuestionController::class);
        Route::apiResource('quizzs', QuizzController::class);
        Route::apiResource('rounds', RoundController::class);
        Route::apiResource('themes', ThemeController::class);
    });
});

Route::get('/test', function () {
    return ["message" => "Subete o hakai suru !"];
});

require __DIR__ . '/auth.php';
