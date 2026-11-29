<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['name' => 'sometimes|string|max:255', 'q' => 'sometimes|string|max:255', 'price_min' => 'sometimes|numeric|min:0', 'price_max' => ['sometimes', 'numeric', 'min:0', ...($this->has('price_min') ? ['gte:price_min'] : [])], 'category_id' => 'sometimes|integer|exists:categories,id', 'sort' => 'sometimes|string|max:150', 'direction' => 'sometimes|in:asc,desc', 'page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100'];
    }
}
