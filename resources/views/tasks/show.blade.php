@php
    use App\Enums\TaskStatus;
    $request = $task->request;
    $device = $request->equipment;
    $late = $isCurrent && $task->status !== TaskStatus::Complete && $task->target_completion_date?->lt(today());
    $pulse = app(App\Services\MaintenancePulse::class)->for([$device->id])[$device->id] ?? [];
@endphp
<x-layout intro="Record your diagnosis, the work done, the test result and any spare parts used." :title="$device->title()" :subtitle="$request->request_no">
    <x-slot:state>@if ($isCurrent)<x-status :of="$task->status" />@endif</x-slot>
    @unless ($isCurrent)
        <p class="message">This repair was given to another technician. You can read it but not change it.</p>
    @endunless

    <div class="split">
        <aside aria-labelledby="details-heading">
            <h2 id="details-heading">Details</h2>
            <dl>
                <x-fact label="Priority"><x-priority :request="$request" /></x-fact>
                <x-fact label="Finish by">@if ($task->target_completion_date)<span @class(['urgent' => $late])>{{ $task->target_completion_date->format('j M Y') }}{{ $late ? ', late' : '' }}</span>@endif</x-fact>
                <x-fact label="Where">{{ collect([$device->department->name, $device->location])->filter()->implode(', ') }}</x-fact>
                <x-fact label="Device"><a href="{{ route('equipment.show', $device) }}">{{ $device->asset_code }}</a></x-fact>
                <x-fact label="Serial number">{{ $device->serial_number }}</x-fact>
                <x-fact label="Reported">{{ $request->reporter->full_name }}, {{ $request->reported_at->format('j M, H:i') }}</x-fact>
                <x-fact label="Assigned">{{ $task->assigner->full_name }}, {{ $task->assigned_at->format('j M, H:i') }}</x-fact>
            </dl>
            <div class="aside-pulse"><p class="quiet">This device, last 6 months</p><x-pulse :events="$pulse" /><x-pulse-key /></div>
        </aside>
        <div>
            <section>
                <h2>Fault</h2>
                <p class="lead-text">{{ $request->description }}</p>
                @if ($task->instructions)<p class="text"><span class="quiet">Instructions:</span> {{ $task->instructions }}</p>@endif
                <x-photos :attachments="$request->attachments" />
            </section>

            <section id="parts">
                <h2>Repair</h2>
                @if ($canUpdate && $task->status === TaskStatus::Assigned)
                    <p>Starting records the time and marks the device as under maintenance.</p>
                    <form method="post" action="{{ route('tasks.start', $task) }}">@csrf<button class="main" type="submit">Start repair</button></form>
                @elseif ($canUpdate)
                    <form method="post" action="{{ route('tasks.update', $task) }}">
                        @csrf @method('put')
                        {{-- Pressing Enter uses the first button in a form. This one makes that "save", not "remove part". --}}
                        <button class="d-none" type="submit" tabindex="-1" aria-hidden="true">Save</button>
                        <div class="fields">
                            <x-field label="Started" name="started_at" type="datetime-local" :value="$task->started_at->format('Y-m-d\TH:i')" required />
                            <x-field label="Finished" name="ended_at" type="datetime-local" hint="If empty, the current time is used" />
                            <x-field label="Diagnosis" name="diagnosis" type="textarea" rows="2" :value="$task->diagnosis" />
                            <x-field label="Work done" name="work_performed" type="textarea" :value="$task->work_performed" />
                            <x-field label="Test result" name="test_result" type="textarea" rows="2" :value="$task->test_result" />
                            <x-field label="Labor cost" name="labor_cost" type="number" step="0.01" min="0" :value="$task->labor_cost" required />
                        </div>
                        <h3>Parts used</h3>
                        <x-parts-used :task="$task" editable />
                        <div class="add-part">
                            <x-field label="Part" name="spare_part_id" type="select" :options="$stock" placeholder="Choose a part" />
                            <x-field label="Quantity" name="quantity" type="number" min="1" value="1" />
                            <button type="submit" formnovalidate formaction="{{ route('tasks.parts.add', $task) }}">Add part</button>
                        </div>
                        <div class="buttons">
                            <button class="main" type="submit" formaction="{{ route('tasks.complete', $task) }}">Repair complete</button>
                            <button type="submit">Save</button>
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
        </div>
    </div>
</x-layout>
