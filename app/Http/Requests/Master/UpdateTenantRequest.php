<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tenantId = $this->route('tenant')?->id ?? $this->route('tenant');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'slug'  => ['sometimes', 'string', 'max:255', "unique:tenants,slug,{$tenantId}", 'regex:/^[a-z0-9\-]+$/'],
            'plan' => ['sometimes', 'in:starter,professional,enterprise'],
        ];
    }
}
