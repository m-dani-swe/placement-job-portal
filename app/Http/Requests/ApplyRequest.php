<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;

class ApplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Application::class, $this->route('opportunity')]);
    }

    public function rules(): array
    {
        return [
            'cover_note' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
