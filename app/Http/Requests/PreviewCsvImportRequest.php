<?php

namespace App\Http\Requests;

use App\Services\CsvImportService;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class PreviewCsvImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['products', 'transactions'])],
            'mode' => ['nullable', 'string', Rule::in(['historical', 'live']), 'required_if:type,transactions'],
            'file' => [
                'required',
                'file',
                'extensions:csv',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value instanceof UploadedFile && $value->getSize() === 0) {
                        $fail('Berkas CSV kosong.');
                    }
                },
                Rule::when(
                    fn (): bool => ($this->file('file')?->getSize() ?? 0) > 0,
                    ['mimes:csv,txt'],
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis data impor wajib dipilih.',
            'type.in' => 'Jenis data impor tidak valid.',
            'mode.required_if' => 'Pilih jenis impor transaksi (Riwayat Lama atau Transaksi Berjalan).',
            'mode.in' => 'Mode impor transaksi tidak valid.',
            'file.required' => 'Berkas CSV wajib dipilih.',
            'file.file' => 'Berkas unggahan tidak valid.',
            'file.mimes' => 'Berkas harus berupa format CSV.',
            'file.extensions' => 'Ekstensi berkas harus .csv.',
            'file.max' => 'Ukuran berkas CSV maksimal 5 MB.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $previous = $this->session()->get('csv_import_preview');

        if (is_array($previous) && isset($previous['token'])) {
            app(CsvImportService::class)->discard((string) $previous['token']);
        }

        $this->session()->forget('csv_import_preview');

        parent::failedValidation($validator);
    }
}
