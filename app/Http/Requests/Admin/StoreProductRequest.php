<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id'      => ['required', 'integer', 'exists:categories,id'],
            'name'             => ['required', 'string', 'max:255'],
            'slug'             => ['nullable', 'string', 'max:255'],
            'description'      => ['nullable', 'string'],
            'price'            => ['required', 'numeric', 'min:0.01'],
            'preparation_time' => ['required', 'integer', 'min:1', 'max:120'],
            'is_available'     => ['boolean'],
            'is_featured'      => ['boolean'],
            'sort_order'       => ['integer', 'min:0'],
        ];
    }
}
