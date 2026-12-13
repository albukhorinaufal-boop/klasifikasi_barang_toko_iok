<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('products', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'selling_price' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'initial_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode barang wajib diisi.',
            'code.max' => 'Kode barang maksimal 50 karakter.',
            'code.unique' => 'Kode barang sudah digunakan.',
            'name.required' => 'Nama barang wajib diisi.',
            'name.max' => 'Nama barang maksimal 150 karakter.',
            'selling_price.required' => 'Harga jual wajib diisi.',
            'selling_price.integer' => 'Harga jual harus berupa bilangan bulat rupiah.',
            'selling_price.min' => 'Harga jual minimal Rp 1.',
            'selling_price.max' => 'Harga jual melebihi batas maksimum.',
            'initial_stock.required' => 'Stok awal wajib diisi.',
            'initial_stock.integer' => 'Stok awal harus berupa bilangan bulat pcs.',
            'initial_stock.min' => 'Stok awal tidak boleh negatif.',
            'initial_stock.max' => 'Stok awal melebihi batas maksimum.',
            'minimum_stock.required' => 'Stok minimum wajib diisi.',
            'minimum_stock.integer' => 'Stok minimum harus berupa bilangan bulat pcs.',
            'minimum_stock.min' => 'Stok minimum tidak boleh negatif.',
            'minimum_stock.max' => 'Stok minimum melebihi batas maksimum.',
        ];
    }
}
