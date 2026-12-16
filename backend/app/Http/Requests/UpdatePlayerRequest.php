<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlayerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $playerId = $this->route('player');

        return [
            'name' => ['sometimes', 'string', 'min:3', 'max:255', Rule::unique('players', 'name')->ignore($playerId)],
            'code' => ['sometimes', 'required', 'string', 'size:6', Rule::unique('players', 'code')->ignore($playerId)],
            'avatar_path' => 'sometimes|nullable|string|max:255',
            'points' => 'sometimes|integer|min:0|max:2147483647',
            'status' => 'sometimes|integer|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'Le nom doit être une chaîne de caractères.',
            'name.min' => 'Le nom doit contenir au moins :min caractères.',
            'name.max' => 'Le nom ne peut pas dépasser :max caractères.',
            'name.unique' => 'Ce nom de joueur est déjà utilisé.',
            'code.size' => 'Le code doit contenir exactement :size caractères.',
        ];
    }
}
