<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchCandidatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // The route is limited to employers.
    }

    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'min_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'skills' => ['nullable', 'array', 'max:10'],
            'skills.*' => ['integer', 'exists:skills,id'],
        ];
    }
}
