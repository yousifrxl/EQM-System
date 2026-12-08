@php
    use App\Enums\TaskStatus;
    $request = $task->request;
    $device = $request->equipment;
@endphp
<x-layout :title="'Repair '.$request->request_no" :subtitle="$isCurrent ? $task->status->label() : null">
    @unless ($isCurrent)
        <p class="message note">This repair was given to another technician. You can read it but not change it.</p>
    @endunless

    <section>
        <h2>Device</h2>
        <dl>
            <x-fact label="Device"><a href="{{ route('equipment.show', $device) }}">{{ $device->title() }}</a> {{ $device->asset_code }}</x-fact>
            <x-fact label="Where">{{ collect([$device->department->name, $device->location])->filter()->implode(', ') }}</x-fact>
            <x-fact label="Serial number">{{ $device->serial_number }}</x-fact>
        </dl>
    </section>

    <section>
        <h2>Fault</h2>
        <dl>
            <x-fact label="Description">{{ $request->description }}</x-fact>
            <x-fact label="Reported">{{ $request->reported_at->format('j M Y, H:i') }} by {{ $request->reporter->full_name }}</x-fact>
            <x-fact label="Priority"><x-priority :request="$request" /></x-fact>
            <x-fact label="Assigned">{{ $task->assigned_at->format('j M Y, H:i') }} by {{ $task->assigner->full_name }}</x-fact>
            <x-fact label="Finish by">{{ $task->target_completion_date?->format('j M Y') }}</x-fact>
            <x-fact label="Instructions">{{ $task->instructions }}</x-fact>
        </dl>
        <x-photos :attachments="$request->attachments" />
    </section>

    <section id="parts">
        <h2>Repair</h2>
        @if ($canUpdate && $task->status === TaskStatus::Assigned)
            <form method="post" action="{{ route('tasks.start', $task) }}">@csrf<button class="main" type="submit">Start repair</button></form>
        @elseif ($canUpdate)
            <form method="post" action="{{ route('tasks.update', $task) }}">
                @csrf @method('put')
                {{-- Pressing Enter uses the first button in a form. This one makes that "save", not "remove part". --}}
                <button class="d-none" type="submit" tabindex="-1" aria-hidden="true">Save</button>
                <x-field label="Started" name="started_at" type="datetime-local" :value="$task->started_at->format('Y-m-d\TH:i')" required />
                <x-field label="Finished" name="ended_at" type="datetime-local" hint="Empty: now" />
                <x-field label="Diagnosis" name="diagnosis" type="textarea" rows="2" :value="$task->diagnosis" />
                <x-field label="Work done" name="work_performed" type="textarea" :value="$task->work_performed" />
                <x-field label="Test result" name="test_result" type="textarea" rows="2" :value="$task->test_result" />
                <x-field label="Labor cost" name="labor_cost" type="number" step="0.01" min="0" :value="$task->labor_cost" required />
                <h3>Parts used</h3>
                <x-parts-used :task="$task" editable />
                <div class="add-part">
                    <x-field label="Part" name="spare_part_id" type="select" :options="$stock" placeholder="Choose" />
                    <x-field label="Quantity" name="quantity" type="number" min="1" value="1" />
                    <button type="submit" formnovalidate formaction="{{ route('tasks.parts.add', $task) }}">Add part</button>
                </div>
                <div class="buttons">
                    <button type="submit">Save</button>
                    <button class="main" type="submit" formaction="{{ route('tasks.complete', $task) }}">Repair complete</button>
                </div>
            </form>
        @else
            <dl>
                <x-fact label="Started">{{ $task->started_at?->format('j M Y, H:i') }}</x-fact>
                <x-fact label="Finished">{{ $task->ended_at?->format('j M Y, H:i') }}</x-fact>
                <x-fact label="Diagnosis">{{ $task->diagnosis }}</x-fact>
                <x-fact label="Work done">{{ $task->work_performed }}</x-fact>
                <x-fact label="Test result">{{ $task->test_result }}</x-fact>
                <x-fact label="Labor cost">{{ number_format($task->labor_cost, 2) }}</x-fact>
            </dl>
            <h3>Parts used</h3>
            <x-parts-used :task="$task" />
        @endif
    </section>

    <section>
        <h2>Earlier work on this device</h2>
        <x-history :entries="$history" />
    </section>
</x-layout>
