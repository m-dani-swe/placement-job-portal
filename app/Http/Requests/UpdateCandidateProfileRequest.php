<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCandidateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole(UserRole::Candidate);
    }

    public function rules(): array
    {
        return [
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'city' => ['nullable', 'string', 'max:100'],
            'experience_years' => ['sometimes', 'integer', 'between:0,60'],
            'visibility' => ['sometimes', Rule::in(['private', 'searchable'])],
            'skill_ids' => ['sometimes', 'array', 'max:30'],
            'skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
            'educations' => ['sometimes', 'array', 'max:20'],
            'educations.*.institution' => ['required', 'string', 'max:255'],
            'educations.*.degree' => ['required', 'string', 'max:255'],
            'educations.*.start_year' => ['required', 'integer', 'between:1950,2100'],
            'educations.*.end_year' => ['nullable', 'integer', 'between:1950,2100', 'gte:educations.*.start_year'],
            'experiences' => ['sometimes', 'array', 'max:30'],
            'experiences.*.company_name' => ['required', 'string', 'max:255'],
            'experiences.*.title' => ['required', 'string', 'max:255'],
            'experiences.*.start_date' => ['required', 'date'],
            'experiences.*.end_date' => ['nullable', 'date', 'after_or_equal:experiences.*.start_date'],
            'experiences.*.description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
