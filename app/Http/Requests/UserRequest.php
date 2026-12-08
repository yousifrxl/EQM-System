<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $user null when creating */
        $user = $this->route('user');

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class), function (string $attribute, mixed $value, callable $fail) use ($user) {
                if ($user?->is($this->user()) && $value !== $user->role->value) {
                    $fail('You cannot change your own role. Ask another administrator.');
                }
            }],
            // Staff report faults for their own department, so they must have one.
            'department_id' => ['nullable', Rule::requiredIf($this->input('role') === Role::DepartmentStaff->value), 'exists:departments,id'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'password' => $user ? ['prohibited'] : ['required', 'confirmed', self::passwordRule()],
        ];
    }

    public static function passwordRule(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Another account already uses this email.',
            'department_id.required' => 'Choose a department. Department Staff can only report faults for their own department.',
        ];
    }
}
