<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('first_name')) {
            $merge['first_name'] = trim((string) $this->input('first_name'));
        }

        if ($this->exists('last_name')) {
            $merge['last_name'] = trim((string) $this->input('last_name'));
        }

        if ($this->exists('email')) {
            $merge['email'] = Str::lower(trim((string) $this->input('email')));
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
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'email.required' => 'Enter a valid, unique email address.',
            'email.email' => 'Enter a valid, unique email address.',
            'email.unique' => 'Enter a valid, unique email address.',
        ];
    }
}
