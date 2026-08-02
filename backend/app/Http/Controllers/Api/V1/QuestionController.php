<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Enums\QuestionType;
use App\Models\Question;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $questions = QuestionResource::collection(Question::with('theme')->where('status', 1)->paginate(10));
        return response()->json($questions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQuestionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $mediaData = [
            'media_path'    => null,
            'original_name' => null,
            'mime_type'     => null,
            'size'          => null,
        ];

        if ($request->hasFile('media') && $validated['type'] !== QuestionType::TEXT->value) {

            $file = $request->file('media');
            $folder = 'questions/' . $validated['type'];
            $filename = 'trivia_' . $validated['type'] . '_' . $file->hashName();

            $mediaData = [
                'media_path'    => $file->storeAs($folder, $filename, 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ];
        }

        $question = Question::create(array_merge([
            'content' => $validated['content'],
            'type'    => $validated['type'],
            'points'  => $validated['points'],
            'status'  => 1,
        ], $mediaData));

        return response()->json([
            'message'  => 'La question a été créée.',
            'question' => new QuestionResource($question)
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $question = Question::with('theme')->findOrFail($id);

        return response()->json([
            'question' => new QuestionResource($question)
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateQuestionRequest $request, string $id): JsonResponse
    {
        $question = Question::findOrFail($id);
        $validated = $request->validated();

        $updateData = [
            'content' => $validated['content'] ?? $question->content,
            'type'    => $validated['type'] ?? $question->type,
            'points'  => $validated['points'] ?? $question->points,
            'status'  => $validated['status'] ?? $question->status,
        ];

        // Handle media update
        if ($request->hasFile('media') && isset($validated['type']) && $validated['type'] !== QuestionType::TEXT->value) {
            // Delete old media if exists
            if ($question->media_path) {
                Storage::disk('public')->delete($question->media_path);
            }

            $file = $request->file('media');
            $folder = 'questions/' . $validated['type'];
            $filename = 'trivia_' . $validated['type'] . '_' . $file->hashName();

            $updateData = array_merge($updateData, [
                'media_path'    => $file->storeAs($folder, $filename, 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ]);
        }

        $question->update($updateData);

        return response()->json([
            'message'  => 'La question a été mise à jour.',
            'question' => new QuestionResource($question)
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $question = Question::findOrFail($id);

        // Delete media if exists
        if ($question->media_path) {
            Storage::disk('public')->delete($question->media_path);
        }

        $question->update(['status' => 0]);

        return response()->json([
            'message' => 'La question a été supprimée.'
        ], 200);
    }

    // Custom method to restore a question
    public function restore(string $id): JsonResponse
    {
        $question = Question::findOrFail($id);
        $question->update(['status' => 1]);

        return response()->json([
            'message' => 'La question a été restaurée.',
            'question' => new QuestionResource($question)
        ], 200);
    }
}
