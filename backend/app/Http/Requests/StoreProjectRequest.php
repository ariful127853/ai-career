<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'role' => ['nullable', 'string', 'max:100'],
            'repo_url' => ['nullable', 'url', 'max:255'],
            'live_url' => ['nullable', 'url', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_featured' => ['sometimes', 'boolean'],
            'technologies' => ['sometimes', 'array'],
            'technologies.*' => ['string', 'max:80'],
            'evidence_file_id' => [
                'nullable',
                'integer',
                Rule::exists('evidence_files', 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }
}
