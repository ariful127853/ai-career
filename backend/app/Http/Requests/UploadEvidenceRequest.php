<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,png,jpg,jpeg,webp,txt',
                'mimetypes:application/pdf,image/png,image/jpeg,image/webp,text/plain',
            ],
            'category' => ['required', 'in:certificate,cv,project_doc,avatar,chat_attachment,other'],
        ];
    }
}
