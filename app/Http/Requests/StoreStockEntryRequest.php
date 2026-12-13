<?php

namespace App\Http\Requests;

use App\Support\DateInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isoDate = DateInput::toIso($this->input('entry_date'));

        if ($isoDate !== null) {
            $this->merge(['entry_date' => $isoDate]);
        }
    }

    public function rules(): array
    {
        return [
            'submission_token' => ['required', 'uuid'],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'entry_date' => ['required', 'date_format:Y-m-d'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'submission_token.required' => 'Halaman perlu dimuat ulang sebelum menyimpan. Silakan muat ulang lalu coba lagi.',
            'submission_token.uuid' => 'Halaman perlu dimuat ulang sebelum menyimpan. Silakan muat ulang lalu coba lagi.',
            'product_id.required' => 'Barang wajib dipilih.',
            'product_id.exists' => 'Barang yang dipilih tidak valid atau sedang nonaktif.',
            'entry_date.required' => 'Tanggal masuk wajib diisi.',
            'entry_date.date_format' => 'Format tanggal masuk harus dd/mm/yyyy.',
            'quantity.required' => 'Jumlah barang masuk wajib diisi.',
            'quantity.integer' => 'Jumlah barang masuk harus berupa bilangan bulat pcs.',
            'quantity.min' => 'Jumlah barang masuk minimal 1 pcs.',
            'quantity.max' => 'Jumlah barang masuk melebihi batas maksimum.',
            'note.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
