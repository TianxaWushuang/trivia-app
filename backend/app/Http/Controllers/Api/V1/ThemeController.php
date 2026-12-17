<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreThemeRequest;
use App\Http\Requests\UpdateThemeRequest;
use App\Http\Resources\ThemeResource;
use App\Models\Theme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThemeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'sometimes|integer|in:0,1']);
        $query = Theme::withCount('questions');

        if (array_key_exists('status', $filters)) {
            $query->where('status', $filters['status']);
        }

        $themes = ThemeResource::collection($query->paginate(10));

        return response()->json($themes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreThemeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = 1;
        $theme = Theme::create($data);

        return response()->json([
            'message' => 'Le thème a été créé.',
            'theme' => new ThemeResource($theme),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $theme = Theme::with('round')->findOrFail($id);

        return response()->json(new ThemeResource($theme));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateThemeRequest $request, string $id): JsonResponse
    {
        $theme = Theme::findOrFail($id);
        $data = $request->validated();
        $theme->update($data);

        return response()->json([
            'message' => 'Le thème a été mis à jour.',
            'theme' => new ThemeResource($theme),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $theme = Theme::findOrFail($id);
        $theme->update(['status' => 0]);

        return response()->json([
            'message' => 'Le thème a été supprimé.',
        ], 200);
    }

    // Custom method to restore a theme
    public function restore(string $id): JsonResponse
    {
        $theme = Theme::where('status', 0)->findOrFail($id);
        $theme->update(['status' => 1]);

        return response()->json([
            'message' => 'Le thème a été restauré.',
            'theme' => new ThemeResource($theme),
        ]);
    }
}
