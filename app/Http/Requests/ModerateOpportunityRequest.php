<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ModerateOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // The routes are limited to admins.
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
