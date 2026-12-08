<?php

namespace App\Http\Requests;

use App\Enums\Level;
use App\Enums\RequestStatus;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTaskRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'seen_status' => ['required', Rule::enum(RequestStatus::class)],
            'service_impact' => ['required', Rule::enum(Level::class)],
            'priority' => ['required', Rule::enum(Level::class)],
            'technician_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Technician->value)->where('is_active', true)],
            'target_completion_date' => ['nullable', 'date', 'after_or_equal:today'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:500', Rule::requiredIf($this->input('seen_status') !== RequestStatus::UnderReview->value)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'technician_id.exists' => 'Choose an active technician.',
            'reason.required' => 'Say why the task is being reassigned.',
        ];
    }
}
