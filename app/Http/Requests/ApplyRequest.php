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
            'resume' => ['nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'resume.mimes' => 'The resume must be a PDF file.',
            'resume.extensions' => 'The resume must be a PDF file.',
            'resume.max' => 'The resume must be 2 MB or smaller.',
        ];
    }
}
