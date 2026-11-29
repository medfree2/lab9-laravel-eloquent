<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $r = $this->isMethod('POST') ? 'required' : 'sometimes';

        return ['first_name' => "$r|required|string|max:255", 'last_name' => "$r|required|string|max:255", 'email' => [$r, 'required', 'email', 'max:255', Rule::unique('clients')->ignore($this->route('client'))], 'phone' => 'sometimes|nullable|string|max:40', 'address' => 'sometimes|nullable|string|max:2000'];
    }
}
