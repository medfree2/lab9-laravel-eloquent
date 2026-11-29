<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:255', 'description' => 'sometimes|nullable|string|max:10000',
            'price' => 'sometimes|required|numeric|min:0|max:999999.99|decimal:0,2',
            'stock' => 'sometimes|required|integer|min:0|max:2147483647',
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
        ];
    }
}
