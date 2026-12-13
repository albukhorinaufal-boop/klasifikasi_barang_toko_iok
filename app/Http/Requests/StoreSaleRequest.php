<?php

namespace App\Http\Requests;

use App\Support\DateInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isoDate = DateInput::toIso($this->input('sale_date'));

        if ($isoDate !== null) {
            $this->merge(['sale_date' => $isoDate]);
        }
    }

    public function rules(): array
    {
        return [
            'submission_token' => ['required', 'uuid'],
            'sale_date' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_active', true)],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'submission_token.required' => 'Halaman perlu dimuat ulang sebelum menyimpan. Silakan muat ulang lalu coba lagi.',
            'submission_token.uuid' => 'Halaman perlu dimuat ulang sebelum menyimpan. Silakan muat ulang lalu coba lagi.',
            'sale_date.required' => 'Tanggal penjualan wajib diisi.',
            'sale_date.date_format' => 'Format tanggal penjualan harus dd/mm/yyyy.',
            'items.required' => 'Nota harus memuat minimal satu barang.',
            'items.min' => 'Nota harus memuat minimal satu barang.',
            'items.max' => 'Satu nota maksimal memuat 200 baris barang.',
            'items.*.product_id.required' => 'Barang pada setiap baris wajib dipilih.',
            'items.*.product_id.exists' => 'Barang yang dipilih tidak valid atau sedang nonaktif.',
            'items.*.quantity.required' => 'Jumlah jual wajib diisi.',
            'items.*.quantity.integer' => 'Jumlah jual harus berupa bilangan bulat pcs.',
            'items.*.quantity.min' => 'Jumlah jual minimal 1 pcs.',
            'items.*.quantity.max' => 'Jumlah jual melebihi batas maksimum.',
        ];
    }
}
