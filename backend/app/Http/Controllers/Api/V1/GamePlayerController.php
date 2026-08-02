<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GamePlayer;
use App\Http\Requests\StoreGamePlayerRequest;
use App\Http\Requests\UpdateGamePlayerRequest;

class GamePlayerController extends Controller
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
    public function store(StoreGamePlayerRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(GamePlayer $gamePlayer)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateGamePlayerRequest $request, GamePlayer $gamePlayer)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(GamePlayer $gamePlayer)
    {
        //
    }
}
