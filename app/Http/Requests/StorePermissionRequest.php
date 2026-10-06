<?php

namespace App\Http\Requests;

use App\PermissionStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('code')) {
            $merge['code'] = Str::lower(trim((string) $this->input('code')));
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
            'code' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*\.[a-z][a-z0-9_]*$/', Rule::unique('permissions', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(PermissionStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Use the form resource.action, lowercase.',
            'code.regex' => 'Use the form resource.action, lowercase.',
            'code.unique' => 'That code already exists.',
            'name.required' => 'Name is required.',
        ];
    }
}
