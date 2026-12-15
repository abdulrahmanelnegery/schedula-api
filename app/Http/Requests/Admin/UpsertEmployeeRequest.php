<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    public function rules(): array
    {
        return [
            'name' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:255'],
            'profile_photo_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'service_ids' => ['sometimes', 'array'],
            'service_ids.*' => ['integer', 'exists:services,id'],
        ];
    }

    /**
     * @return array{name?: string, profile_photo_url?: ?string}
     */
    public function employeeAttributes(): array
    {
        return $this->safe()->except('service_ids');
    }

    /**
     * @return list<int>|null null when the request does not touch the services
     */
    public function serviceIds(): ?array
    {
        return $this->has('service_ids') ? array_map('intval', (array) $this->input('service_ids')) : null;
    }
}
