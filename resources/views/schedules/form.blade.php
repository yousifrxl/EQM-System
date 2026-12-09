<x-layout intro="Plan a check that repeats for one device. Fields marked * are required." :title="$schedule->exists ? 'Edit schedule' : 'New schedule'" :subtitle="$schedule->exists ? $schedule->equipment->title().', '.$schedule->equipment->asset_code : null">
    <form method="post" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}">
        @csrf
        @if ($schedule->exists) @method('put') @endif
        <div class="fields">
            @unless ($schedule->exists)
                <x-field label="Device" name="equipment_id" type="select" :options="$equipment" placeholder="Choose" required />
            @endunless
            <x-field label="Work" name="title" :value="$schedule->title" required maxlength="160" />
            <x-field label="Repeat every (days)" name="interval_days" type="number" min="1" max="3650" :value="$schedule->interval_days ?? 90" required />
            <x-field :label="$schedule->exists ? 'Next due' : 'First due'" name="next_due_date" type="date" :value="$schedule->next_due_date?->toDateString()" required />
            <x-field label="Technician" name="assigned_technician_id" type="select" :value="$schedule->assigned_technician_id" :options="$technicians" placeholder="Choose" required />
        </div>
        <div class="buttons">
            <button class="main" type="submit">Save</button>
            <a class="button" href="{{ $schedule->exists ? route('schedules.show', $schedule) : route('schedules.index') }}">Cancel</a>
        </div>
    </form>
</x-layout>
