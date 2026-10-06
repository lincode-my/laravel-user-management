<?php

namespace App\Http\Requests;

use App\RoleStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('code')) {
            $merge['code'] = trim((string) $this->input('code'));
        }

        if ($this->exists('name')) {
            $merge['name'] = trim((string) $this->input('name'));
        }

        if ($this->exists('description')) {
            $description = trim((string) $this->input('description'));
            $merge['description'] = $description === '' ? null : $description;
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
            'code' => ['required', 'string', 'regex:/^[A-Z][A-Z0-9_]{2,49}$/', Rule::unique('roles', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(RoleStatus::class)],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::exists('permissions', 'code')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Use UPPER_SNAKE, 3-50 characters.',
            'code.regex' => 'Use UPPER_SNAKE, 3-50 characters.',
            'code.unique' => 'That code is already in use.',
            'name.required' => 'Name is required.',
        ];
    }
}
