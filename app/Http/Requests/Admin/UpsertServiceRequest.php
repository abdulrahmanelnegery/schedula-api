<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    public function rules(): array
    {
        return [
            'title' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:255'],
            'duration' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'integer', 'min:5', 'max:480'],
            'price' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'integer', 'min:0'],
        ];
    }
}
