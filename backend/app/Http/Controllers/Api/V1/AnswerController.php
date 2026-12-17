<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnswerRequest;
use App\Http\Requests\UpdateAnswerRequest;
use App\Http\Resources\AnswerResource;
use App\Models\Answer;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class AnswerController extends Controller
{
    public function index(string $question): JsonResponse
    {
        $question = Question::findOrFail($question);

        return response()->json(AnswerResource::collection($question->answers()->latest('id')->get()));
    }

    public function store(StoreAnswerRequest $request, string $question): JsonResponse
    {
        $question = Question::findOrFail($question);
        $validated = $request->validated();
        $mediaData = $this->storeMedia($request);

        try {
            $answer = $question->answers()->create([
                'content' => $validated['content'] ?? null,
                ...$mediaData,
            ]);
        } catch (\Throwable $exception) {
            if ($mediaData['media_path'] !== null) {
                Storage::disk('public')->delete($mediaData['media_path']);
            }

            throw $exception;
        }

        return response()->json(['answer' => new AnswerResource($answer)], 201);
    }

    public function show(string $question, string $answer): JsonResponse
    {
        $answer = $this->findAnswer($question, $answer);

        return response()->json(['answer' => new AnswerResource($answer)]);
    }

    public function update(UpdateAnswerRequest $request, string $question, string $answer): JsonResponse
    {
        $answer = $this->findAnswer($question, $answer);
        $validated = $request->validated();
        $oldMediaPath = $answer->media_path;
        $updateData = [];
        $newMediaPath = null;

        if (array_key_exists('content', $validated)) {
            $updateData['content'] = $validated['content'];
        }

        if ($request->hasFile('media')) {
            $mediaData = $this->storeMedia($request);
            $newMediaPath = $mediaData['media_path'];
            $updateData = array_merge($updateData, $mediaData);
        } elseif ($request->boolean('remove_media')) {
            $updateData = array_merge($updateData, $this->emptyMediaData());
        }

        if ($updateData !== []) {
            try {
                $answer->update($updateData);
            } catch (\Throwable $exception) {
                if ($newMediaPath !== null) {
                    Storage::disk('public')->delete($newMediaPath);
                }

                throw $exception;
            }
        }

        if ($oldMediaPath !== null && $oldMediaPath !== $answer->media_path) {
            Storage::disk('public')->delete($oldMediaPath);
        }

        return response()->json(['answer' => new AnswerResource($answer)]);
    }

    public function destroy(string $question, string $answer): JsonResponse
    {
        $answer = $this->findAnswer($question, $answer);

        $mediaPath = $answer->media_path;
        $answer->delete();

        if ($mediaPath !== null) {
            Storage::disk('public')->delete($mediaPath);
        }

        return response()->noContent();
    }

    /**
     * @return array{media_path: ?string, original_name: ?string, mime_type: ?string, size: ?int}
     */
    private function storeMedia(StoreAnswerRequest|UpdateAnswerRequest $request): array
    {
        if (! $request->hasFile('media')) {
            return $this->emptyMediaData();
        }

        $file = $request->file('media');
        $path = $file->store('answers', 'public');

        if ($path === false) {
            abort(500, 'Answer media could not be stored.');
        }

        return [
            'media_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    /**
     * @return array{media_path: null, original_name: null, mime_type: null, size: null}
     */
    private function emptyMediaData(): array
    {
        return [
            'media_path' => null,
            'original_name' => null,
            'mime_type' => null,
            'size' => null,
        ];
    }

    private function findAnswer(string $question, string $answer): Answer
    {
        return Answer::query()
            ->where('question_id', $question)
            ->findOrFail($answer);
    }
}
