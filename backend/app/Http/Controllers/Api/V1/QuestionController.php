<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\QuestionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use App\Models\Theme;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate(['status' => 'sometimes|integer|in:0,1']);
        $query = Question::query();

        if (array_key_exists('status', $filters)) {
            $query->where('status', $filters['status']);
        }

        $questions = QuestionResource::collection($query->paginate(10));

        return response()->json($questions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQuestionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $mediaData = [
            'media_path' => null,
            'original_name' => null,
            'mime_type' => null,
            'size' => null,
        ];

        if ($request->hasFile('media') && $validated['type'] !== QuestionType::TEXT->value) {

            $file = $request->file('media');
            $folder = 'questions/'.$validated['type'];
            $filename = 'trivia_'.$validated['type'].'_'.$file->hashName();

            $mediaData = [
                'media_path' => $file->storeAs($folder, $filename, 'public'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ];

            if ($mediaData['media_path'] === false) {
                abort(500, __('messages.question_media_store_failed'));
            }
        }

        try {
            $question = DB::transaction(function () use ($validated, $mediaData): Question {
                Theme::query()
                    ->whereKey($validated['theme_id'])
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureClueValueIsAvailable($validated['theme_id'], $validated['points']);

                return Question::create(array_merge([
                    'theme_id' => $validated['theme_id'],
                    'content' => $validated['content'],
                    'type' => $validated['type'],
                    'points' => $validated['points'],
                    'status' => 1,
                ], $mediaData));
            }, attempts: 3);
        } catch (\Throwable $exception) {
            if ($mediaData['media_path'] !== null) {
                Storage::disk('public')->delete($mediaData['media_path']);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'La question a été créée.',
            'question' => new QuestionResource($question),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $question = Question::findOrFail($id);

        return response()->json([
            'question' => new QuestionResource($question),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateQuestionRequest $request, string $id): JsonResponse
    {
        $question = Question::findOrFail($id);
        $validated = $request->validated();
        $disk = Storage::disk('public');
        $oldMediaPath = $question->media_path;
        $newMediaPath = null;
        $questionType = isset($validated['type']) ? QuestionType::from($validated['type']) : $question->type;

        $updateData = [
            'theme_id' => $validated['theme_id'] ?? $question->theme_id,
            'content' => $validated['content'] ?? $question->content,
            'type' => $questionType,
            'points' => $validated['points'] ?? $question->points,
            'status' => $validated['status'] ?? $question->status,
        ];

        if ($questionType === QuestionType::TEXT) {
            $updateData = array_merge($updateData, [
                'media_path' => null,
                'original_name' => null,
                'mime_type' => null,
                'size' => null,
            ]);
        } elseif ($request->hasFile('media')) {
            $file = $request->file('media');
            $folder = 'questions/'.$questionType->value;
            $filename = 'trivia_'.$questionType->value.'_'.$file->hashName();
            $newMediaPath = $file->storeAs($folder, $filename, 'public');

            if ($newMediaPath === false) {
                abort(500, __('messages.question_media_store_failed'));
            }

            $updateData = array_merge($updateData, [
                'media_path' => $newMediaPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }

        try {
            [$question, $oldMediaPath] = DB::transaction(function () use ($id, $updateData, $validated): array {
                $question = Question::query()->lockForUpdate()->findOrFail($id);
                $oldMediaPath = $question->media_path;
                Theme::query()
                    ->whereKey($updateData['theme_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->ensureClueValueIsAvailable(
                    (int) $updateData['theme_id'],
                    (int) $updateData['points'],
                    (int) $question->id,
                    array_key_exists('points', $validated) ? 'points' : 'theme_id',
                );

                $question->update($updateData);

                return [$question, $oldMediaPath];
            }, attempts: 3);
        } catch (\Throwable $exception) {
            if ($newMediaPath !== null) {
                $disk->delete($newMediaPath);
            }

            throw $exception;
        }

        if ($oldMediaPath !== null && $oldMediaPath !== $question->media_path) {
            $disk->delete($oldMediaPath);
        }

        return response()->json([
            'message' => 'La question a été mise à jour.',
            'question' => new QuestionResource($question),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        $question = Question::findOrFail($id);
        $question->update(['status' => 0]);

        return response()->json([
            'message' => 'La question a été supprimée.',
        ], 200);
    }

    // Custom method to restore a question
    public function restore(string $id): JsonResponse
    {
        $question = Question::where('status', 0)->findOrFail($id);
        $question->update(['status' => 1]);

        return response()->json([
            'message' => 'La question a été restaurée.',
            'question' => new QuestionResource($question),
        ], 200);
    }

    private function ensureClueValueIsAvailable(
        int $themeId,
        int $points,
        ?int $exceptQuestionId = null,
        string $errorField = 'points',
    ): void {
        $duplicateExists = Question::query()
            ->where('theme_id', $themeId)
            ->where('points', $points)
            ->when(
                $exceptQuestionId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $exceptQuestionId),
            )
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                $errorField => __('messages.duplicate_clue_value'),
            ]);
        }
    }
}
