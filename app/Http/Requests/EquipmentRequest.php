<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Equipment|null $equipment null when creating */
        $equipment = $this->route('equipment');

        return [
            'asset_code' => ['required', 'string', 'max:60', Rule::unique('equipment')->ignore($equipment)],
            'name' => ['required', 'string', 'max:150'],
            'model' => ['nullable', 'string', 'max:120'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:120', Rule::unique('equipment')->ignore($equipment)],
            'department_id' => ['required', 'exists:departments,id'],
            'location' => ['nullable', 'string', 'max:200'],
            'importance' => ['required', Rule::enum(Level::class)],
            'status' => ['required', Rule::enum(EquipmentStatus::class), function (string $attribute, mixed $value, callable $fail) use ($equipment) {
                if ($value === EquipmentStatus::Retired->value && $equipment?->openRequests()->exists()) {
                    $fail(Equipment::CANNOT_RETIRE);
                }
            }],
            'purchase_date' => ['nullable', 'date', 'before_or_equal:today'],
            'warranty_expiry' => ['nullable', 'date', Rule::when($this->filled('purchase_date'), 'after_or_equal:purchase_date')],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.config('mems.uploads.max_kilobytes')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'asset_code.unique' => 'This asset code is already registered.',
            'serial_number.unique' => 'This serial number is already registered.',
            'photo.max' => 'The photo must be 5 MB or smaller.',
        ];
    }
}
