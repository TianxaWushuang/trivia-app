<?php

use App\Http\Controllers\Api\V1\AnswerController;
use App\Http\Controllers\Api\V1\GameController;
use App\Http\Controllers\Api\V1\PlayerController;
use App\Http\Controllers\Api\V1\QuestionController;
use App\Http\Controllers\Api\V1\QuizzController;
use App\Http\Controllers\Api\V1\RoundController;
use App\Http\Controllers\Api\V1\ThemeController;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'active.user', 'throttle:api'])->group(function (): void {
    Route::get('/user', function (Request $request): JsonResponse {
        return response()->json((new UserResource($request->user()))->resolve())
            ->header('Cache-Control', 'no-store, private');
    });

    Route::prefix('v1')->group(function (): void {
        Route::post('/games', [GameController::class, 'store']);
        Route::patch('/games/{roomCode}/state', [GameController::class, 'updateState']);
        Route::post('/games/{roomCode}/players', [GameController::class, 'addPlayer']);
        Route::post('/games/{roomCode}/buzz/reset', [GameController::class, 'resetBuzzer']);
        Route::post('/games/{roomCode}/resolve', [GameController::class, 'resolveAnswer']);
        Route::delete('/games/{roomCode}', [GameController::class, 'destroy']);

        Route::apiResource('players', PlayerController::class)->only(['index', 'show']);
        Route::apiResource('questions', QuestionController::class)->only(['index', 'show']);
        Route::apiResource('quizzs', QuizzController::class)->only(['index', 'show']);
        Route::apiResource('rounds', RoundController::class)->only(['index', 'show']);
        Route::apiResource('themes', ThemeController::class)->only(['index', 'show']);

        Route::middleware('api.admin')->group(function (): void {
            Route::get('/questions/{question}/answers/{answer}/media', [AnswerController::class, 'media'])
                ->name('api.v1.questions.answers.media');
            Route::apiResource('questions.answers', AnswerController::class)
                ->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::patch('/players/{player}/points', [PlayerController::class, 'updatePoints']);
            Route::patch('/players/{player}/restore', [PlayerController::class, 'restore']);
            Route::patch('/questions/{question}/restore', [QuestionController::class, 'restore']);
            Route::patch('/quizzs/{quizz}/restore', [QuizzController::class, 'restore']);
            Route::patch('/rounds/{round}/restore', [RoundController::class, 'restore']);
            Route::patch('/themes/{theme}/restore', [ThemeController::class, 'restore']);

            Route::apiResource('players', PlayerController::class)->except(['index', 'show']);
            Route::apiResource('questions', QuestionController::class)->except(['index', 'show']);
            Route::apiResource('quizzs', QuizzController::class)->except(['index', 'show']);
            Route::apiResource('rounds', RoundController::class)->except(['index', 'show']);
            Route::apiResource('themes', ThemeController::class)->except(['index', 'show']);
        });
    });
});

Route::prefix('v1')->middleware(['game.participant', 'throttle:api'])->group(function (): void {
    Route::get('/games/{roomCode}/state', [GameController::class, 'state']);
    Route::post('/games/{roomCode}/buzz', [GameController::class, 'buzz']);
});

Route::get('/test', function (): JsonResponse {
    return response()->json(['message' => 'L’API fonctionne correctement.']);
})->middleware('throttle:api');

require __DIR__.'/auth.php';
