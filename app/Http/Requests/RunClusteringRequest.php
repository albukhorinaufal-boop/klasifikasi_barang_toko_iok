<?php

namespace App\Http\Requests;

use App\Support\DateInput;
use Illuminate\Foundation\Http\FormRequest;

class RunClusteringRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $startIso = DateInput::toIso($this->input('start_date'));
        $endIso = DateInput::toIso($this->input('end_date'));

        $updates = [];

        if ($startIso !== null) {
            $updates['start_date'] = $startIso;
        }

        if ($endIso !== null) {
            $updates['end_date'] = $endIso;
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.required' => 'Tanggal awal periode wajib diisi.',
            'start_date.date_format' => 'Format tanggal awal harus dd/mm/yyyy.',
            'end_date.required' => 'Tanggal akhir periode wajib diisi.',
            'end_date.date_format' => 'Format tanggal akhir harus dd/mm/yyyy.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ];
    }
}
