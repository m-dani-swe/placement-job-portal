<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOpportunitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:30'],
            'work_mode' => ['nullable', Rule::in(['onsite', 'remote', 'hybrid'])],
            'skill_id' => ['nullable', 'integer'],
            'mine' => ['nullable', 'boolean'],
        ];
    }
}
