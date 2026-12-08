<?php

namespace App\Http\Requests;

use App\Models\MaintenanceTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Repair notes. Saving progress accepts blanks; completing the task does not (FR-25, FR-27). */
class RepairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var MaintenanceTask $task */
        $task = $this->route('task');
        $needed = $this->routeIs('tasks.complete') ? 'required' : 'nullable';

        return [
            // The form has no seconds, so compare with the start of the minute.
            'started_at' => ['required', 'date', 'before_or_equal:now', 'after_or_equal:'.$task->request->reported_at->startOfMinute()],
            'ended_at' => ['nullable', 'date', 'before_or_equal:now', Rule::when($this->filled('started_at'), 'after_or_equal:started_at')],
            'diagnosis' => [$needed, 'string', 'max:5000'],
            'work_performed' => [$needed, 'string', 'max:5000'],
            'test_result' => [$needed, 'string', 'max:2000'],
            'labor_cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'started_at.after_or_equal' => 'The repair cannot start before the fault was reported.',
            'started_at.before_or_equal' => 'The start time is in the future.',
            'ended_at.after_or_equal' => 'The finish time is before the start time.',
            'ended_at.before_or_equal' => 'The finish time is in the future.',
            'test_result.required' => 'Test the device and record the result before completing the task.',
        ];
    }
}
