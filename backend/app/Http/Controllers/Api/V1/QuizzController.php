<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuizzRequest;
use App\Http\Requests\UpdateQuizzRequest;
use App\Http\Resources\QuizzResource;
use App\Models\Quizz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuizzController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'sometimes|integer|in:0,1']);
        $query = Quizz::withCount('rounds');

        if (array_key_exists('status', $filters)) {
            $query->where('status', $filters['status']);
        }

        $quizzs = QuizzResource::collection($query->paginate(10));

        return response()->json($quizzs);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQuizzRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = 1;
        $quizz = Quizz::create($data);

        return response()->json([
            'message' => 'Le questionnaire a été créé.',
            'quizz' => new QuizzResource($quizz),
        ], 201);
    }

    /**
     * Display the specified resource.
     */

    // public function show(Quizz $quizz)
    // {
    //     return response()->json($quizz);
    // }

    public function show(string $id): JsonResponse
    {
        $quizz = Quizz::findOrFail($id);

        return response()->json(new QuizzResource($quizz));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateQuizzRequest $request, string $id): JsonResponse
    {
        $quizz = Quizz::findOrFail($id);
        $data = $request->validated();
        $quizz->update($data);

        return response()->json([
            'message' => 'Le questionnaire a été mis à jour.',
            'quizz' => new QuizzResource($quizz),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $quizz = Quizz::findOrFail($id);
        $quizz->update(['status' => 0]);

        return response()->json([
            'message' => 'Le questionnaire a été supprimé.',
        ], 200);
    }

    // Custom method to restore a quizz
    public function restore(string $id): JsonResponse
    {
        $quizz = Quizz::where('status', 0)->findOrFail($id);
        $quizz->update(['status' => 1]);

        return response()->json([
            'message' => 'Le questionnaire a été restauré.',
            'quizz' => new QuizzResource($quizz),
        ], 200);
    }
}
