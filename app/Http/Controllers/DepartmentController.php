<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('departments.index', [
            'departments' => Department::withCount(['users', 'equipment'])->orderBy('name')->paginate(config('mems.per_page')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $department = new Department($this->validated($request));
        DB::transaction(fn () => $this->audit->saveAndRecord('department.created', $department));

        return redirect()->route('departments.index')->with('status', "Added {$department->name}.");
    }

    public function edit(Department $department): View
    {
        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $department->fill($this->validated($request, $department));
        DB::transaction(fn () => $this->audit->saveAndRecord('department.updated', $department));

        return redirect()->route('departments.index')->with('status', "Saved {$department->name}.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        if ($department->users()->exists() || $department->equipment()->exists()) {
            throw ValidationException::withMessages([
                'action' => "{$department->name} still has users or equipment. Move them to another department first.",
            ]);
        }

        DB::transaction(function () use ($department) {
            $this->audit->record('department.deleted', $department, $department->getAttributes());
            $department->delete();
        });

        return redirect()->route('departments.index')->with('status', "Deleted {$department->name}.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Department $department = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('departments')->ignore($department)],
            'location' => ['nullable', 'string', 'max:200'],
        ], ['name.unique' => 'A department with this name already exists.']);
    }
}
