<?php

namespace App\Http\Requests;

use App\Enums\OpportunityStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = Company::find($this->integer('company_id'));

        // A missing company_id falls through so validation can report it.
        return $company
            ? $this->user()->can('create', [Opportunity::class, $company])
            : $this->user()->hasRole(UserRole::Employer, UserRole::Admin);
    }

    public function rules(): array
    {
        $aboveMinimum = $this->filled('salary_min') ? ['gte:salary_min'] : [];

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->withoutTrashed()],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'type' => ['required', Rule::in(['full_time', 'part_time', 'internship', 'contract'])],
            'work_mode' => ['required', Rule::in(['onsite', 'remote', 'hybrid'])],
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
