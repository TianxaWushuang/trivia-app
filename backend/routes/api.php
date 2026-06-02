<?php

use App\Http\Controllers\Api\V1\QuizzController;
use App\Http\Controllers\Api\V1\RoundController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::prefix('v1')->group(function () {
        Route::apiResource('quizzs', QuizzController::class);
        Route::apiResource('rounds', RoundController::class);
    });
});

Route::get('/test', function () {
    return ["message" => "Subete o hakai suru !"];
});

require __DIR__ . '/auth.php';
