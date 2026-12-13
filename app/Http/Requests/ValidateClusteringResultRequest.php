<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ValidateClusteringResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        return [
            'is_valid' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_valid.required' => 'Status validasi wajib dipilih.',
            'is_valid.boolean' => 'Status validasi tidak valid.',
        ];
    }
}
