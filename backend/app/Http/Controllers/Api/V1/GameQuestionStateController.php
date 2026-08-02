<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GameQuestionState;
use App\Http\Requests\StoreGameQuestionStateRequest;
use App\Http\Requests\UpdateGameQuestionStateRequest;

class GameQuestionStateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreGameQuestionStateRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(GameQuestionState $gameQuestionState)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGameQuestionStateRequest $request, GameQuestionState $gameQuestionState)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(GameQuestionState $gameQuestionState)
    {
        //
    }
}
