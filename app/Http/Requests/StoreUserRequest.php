<?php

namespace App\Http\Requests;

use App\RoleStatus;
use App\UserStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('username')) {
            $merge['username'] = Str::lower(trim((string) $this->input('username')));
        }

        if ($this->exists('email')) {
            $merge['email'] = Str::lower(trim((string) $this->input('email')));
        }

        if ($this->exists('first_name')) {
            $merge['first_name'] = trim((string) $this->input('first_name'));
        }

        if ($this->exists('last_name')) {
            $merge['last_name'] = trim((string) $this->input('last_name'));
        }

        if ($this->exists('country_iso')) {
            $merge['country_iso'] = Str::upper(trim((string) $this->input('country_iso')));
        }

        if ($this->exists('phone_number')) {
            $merge['phone_number'] = trim((string) $this->input('phone_number'));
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
            'username' => ['required', 'string', 'regex:/^[a-z0-9._]{3,50}$/', Rule::unique('users', 'username')],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'country_iso' => ['required', 'string', 'regex:/^[A-Z]{2}$/'],
            'phone_number' => [
                'required',
                'string',
                'regex:/^[0-9]{7,15}$/',
                Rule::unique('users', 'phone_number')->where(
                    fn ($query) => $query->where('country_code', (string) $this->input('country_code')),
                ),
            ],
            'role_code' => [
                'required',
                'string',
                Rule::exists('roles', 'code')->where('status', RoleStatus::Active->value),
            ],
            'status' => ['required', Rule::enum(UserStatus::class)->only([
                UserStatus::Active,
                UserStatus::Inactive,
                UserStatus::Pending,
            ])],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Username is required and must be 3-50 valid characters.',
            'username.regex' => 'Username is required and must be 3-50 valid characters.',
            'username.unique' => 'Username is required and must be 3-50 valid characters.',
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'email.required' => 'Enter a valid, unique email address.',
            'email.email' => 'Enter a valid, unique email address.',
            'email.unique' => 'Enter a valid, unique email address.',
            'phone_number.required' => 'Enter 7-15 digits.',
            'phone_number.regex' => 'Enter 7-15 digits.',
            'phone_number.unique' => 'That phone number is already in use for this country code.',
            'password.required' => 'Passwords do not match the policy, or do not match each other.',
            'password.confirmed' => 'Passwords do not match the policy, or do not match each other.',
            'role_code.required' => 'Choose a role.',
            'role_code.exists' => 'Choose an active role.',
        ];
    }
}
