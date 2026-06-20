<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpsertScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        $rules = [
            'starts_at' => [$required, 'date'],
            'ends_at'   => [$required, 'date', 'after_or_equal:starts_at'],
        ];

        $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

        foreach ($days as $day) {
            $rules["{$day}_starts_at"] = ['sometimes', 'nullable', 'date_format:H:i'];
            $rules["{$day}_ends_at"]   = ['sometimes', 'nullable', 'date_format:H:i', "after:{$day}_starts_at"];
        }

        return $rules;
    }
}
