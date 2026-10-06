<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('theme_preset') === '') {
            $merge['theme_preset'] = null;
        }

        if ($this->input('theme_mode') === '') {
            $merge['theme_mode'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'theme_preset' => ['sometimes', 'nullable', 'string', Rule::in([
                'Default Blue',
                'Corporate Navy',
                'Emerald',
                'Slate',
                'Violet',
                'Amber',
            ])],
            'theme_mode' => ['sometimes', 'nullable', 'string', Rule::in(['light', 'dark', 'system'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'theme_preset.in' => 'Choose a palette from the list.',
            'theme_mode.in' => 'Choose light, dark, or system.',
        ];
    }
}
