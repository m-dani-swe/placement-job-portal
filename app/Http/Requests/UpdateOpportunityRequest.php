<?php

namespace App\Http\Requests;

use App\Enums\OpportunityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('opportunity'));
    }

    public function rules(): array
    {
        // Compare against the saved minimum when the request does not send one.
        $minimum = $this->has('salary_min') ? $this->input('salary_min') : $this->route('opportunity')->salary_min;
        $aboveMinimum = is_numeric($minimum) ? ['min:'.(int) $minimum] : [];

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:10000'],
            'type' => ['sometimes', 'required', Rule::in(['full_time', 'part_time', 'internship', 'contract'])],
            'work_mode' => ['sometimes', 'required', Rule::in(['onsite', 'remote', 'hybrid'])],
            'city' => ['nullable', 'string', 'max:100'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:100000000', ...$aboveMinimum],
            'status' => ['sometimes', Rule::enum(OpportunityStatus::class)],
            'deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'skill_ids' => ['sometimes', 'array', 'max:20'],
            'skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
        ];
    }
}
