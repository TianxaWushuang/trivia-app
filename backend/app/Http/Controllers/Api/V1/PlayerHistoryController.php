<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlayerHistory;
use App\Http\Requests\StorePlayerHistoryRequest;
use App\Http\Requests\UpdatePlayerHistoryRequest;

class PlayerHistoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePlayerHistoryRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(PlayerHistory $playerHistory)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePlayerHistoryRequest $request, PlayerHistory $playerHistory)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PlayerHistory $playerHistory)
    {
        //
    }
}
