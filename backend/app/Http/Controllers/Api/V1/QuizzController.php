<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuizzRequest;
use App\Http\Resources\QuizzResource;
use App\Models\Quizz;
use Illuminate\Http\Request;

class QuizzController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $quizzs = QuizzResource::collection(Quizz::where('status', 1)->paginate(10));
        return response()->json($quizzs);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQuizzRequest $request)
    {
        $data = $request->validated();
        $quizz = Quizz::create($data);
        return response()->json(new QuizzResource($quizz), 201);
    }

    /**
     * Display the specified resource.
     */

    // public function show(Quizz $quizz)
    // {
    //     return response()->json($quizz);
    // }

    public function show(string $id)
    {
        $quizz = Quizz::findOrFail($id);
        return response()->json(new QuizzResource($quizz));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $quizz = Quizz::findOrFail($id);
        $data = $request->validate([
            'title' => 'required|string|min:3|max:255',
        ]);
        $quizz->update($data);
        return response()->json(new QuizzResource($quizz));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $quizz = Quizz::findOrFail($id);
        $quizz->update(['status' => 0]);
        
        return response()->json(null, 204);
    }
}
