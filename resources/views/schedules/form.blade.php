<x-layout :title="$schedule->exists ? 'Edit Schedule' : 'New Schedule'" :subtitle="$schedule->exists ? $schedule->equipment->title() : null">
    <form class="panel" method="post" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}">
        @csrf
        @if ($schedule->exists) @method('put') @endif
        <div class="row">
            @unless ($schedule->exists)
                <x-field class="col-md-6" label="Equipment" name="equipment_id" type="select" :options="$equipment" placeholder="Select a device" required />
            @endunless
            <x-field class="col-md-6" label="Task" name="title" :value="$schedule->title" required maxlength="160" placeholder="Quarterly inspection" />
            <x-field class="col-md-4" label="Interval (days)" name="interval_days" type="number" min="1" max="3650" :value="$schedule->interval_days ?? 90" required />
            <x-field class="col-md-4" :label="$schedule->exists ? 'Next due date' : 'First due date'" name="next_due_date" type="date" :value="$schedule->next_due_date?->toDateString()" required />
            <x-field class="col-md-4" label="Technician" name="assigned_technician_id" type="select" :value="$schedule->assigned_technician_id" :options="$technicians" placeholder="Select a technician" required />
        </div>
        <div class="form-buttons">
            <button class="btn btn-primary" type="submit">Save</button>
            <a class="btn btn-quiet" href="{{ $schedule->exists ? route('schedules.show', $schedule) : route('schedules.index') }}">Cancel</a>
        </div>
    </form>
</x-layout>
