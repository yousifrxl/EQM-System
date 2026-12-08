<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FaultReportRequest extends FormRequest
{
    use PhotoRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Only devices of the reporter's own department that are still in use.
            'equipment_id' => ['required', Rule::exists('equipment', 'id')
                ->where('department_id', $this->user()->department_id)
                ->whereNot('status', EquipmentStatus::Retired->value)],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
            'device_unusable' => ['nullable', 'boolean'],
            ...$this->photoRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'equipment_id.required' => 'Choose the faulty device.',
            'equipment_id.exists' => 'Choose a device from your own department.',
            'description.required' => 'Describe what is wrong with the device.',
            ...$this->photoMessages(),
        ];
    }
}
