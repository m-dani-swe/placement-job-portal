<?php

namespace App\Http\Requests;

use App\Enums\ApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('application'));
    }

    public function rules(): array
    {
        // Withdrawing belongs to the candidate, so an employer cannot choose it.
        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)->except(ApplicationStatus::Withdrawn)],
        ];
    }
}
