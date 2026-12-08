@php
    use App\Enums\TaskStatus;
    $request = $task->request;
    $local = 'Y-m-d\TH:i';
@endphp
<x-layout :title="'Repair Task — '.$request->request_no" :subtitle="$request->equipment->title().' · '.$request->equipment->department->name">
    @unless ($isCurrent)
        <p class="notice notice-warn">This task was given to another technician. You can read it but not change it.</p>
    @endunless
    <div class="row">
        <div class="col-lg-6">
            <section class="panel">
                <h2>Fault details</h2>
                <dl class="facts">
                    <dt>Equipment</dt><dd><a href="{{ route('equipment.show', $request->equipment) }}">{{ $request->equipment->title() }}</a> ({{ $request->equipment->asset_code }})</dd>
                    <dt>Location</dt><dd>{{ $request->equipment->department->name }}{{ $request->equipment->location ? ', '.$request->equipment->location : '' }}</dd>
                    <dt>Priority</dt><dd><x-badge :of="$request->priority" /></dd>
                    <dt>Reported by</dt><dd>{{ $request->reporter->full_name }}, {{ $request->reported_at->format('j M Y H:i') }}</dd>
                    <dt>Assigned by</dt><dd>{{ $task->assigner->full_name }}, {{ $task->assigned_at->format('j M Y H:i') }}</dd>
                    <dt>Target date</dt><dd>{{ $task->target_completion_date?->format('j M Y') ?? '—' }}</dd>
                </dl>
                <h3>Fault description</h3>
                <p class="prose">{{ $request->description }}</p>
                @if ($task->instructions)<h3>Instructions</h3><p class="prose">{{ $task->instructions }}</p>@endif
                <x-photos :attachments="$request->attachments" />
                <h3>Device history</h3>
                <x-history :entries="$history" compact />
            </section>
        </div>
        <div class="col-lg-6">
            @if ($canUpdate && $task->status === TaskStatus::Assigned)
                <form class="panel" method="post" action="{{ route('tasks.start', $task) }}">
                    @csrf
                    <h2>Ready to begin?</h2>
                    <p>Starting records the time, marks the device as under maintenance and tells the department.</p>
                    <button class="btn btn-primary" type="submit">Start task</button>
                </form>
            @elseif ($canUpdate)
                <form class="panel" method="post" action="{{ route('tasks.update', $task) }}">
                    @csrf @method('put')
                    {{-- Pressing Enter uses the first button in a form. This one makes that "save", not "remove part". --}}
                    <button class="d-none" type="submit" tabindex="-1" aria-hidden="true">Save progress</button>
                    <h2>Update task <x-badge :of="$task->status" /></h2>
                    <div class="row">
                        <x-field class="col-sm-6" label="Start" name="started_at" type="datetime-local" :value="$task->started_at->format($local)" required />
                        <x-field class="col-sm-6" label="Finish" name="ended_at" type="datetime-local" hint="Leave empty to use the time you complete the task." />
                    </div>
                    <x-field label="Diagnosis" name="diagnosis" type="textarea" rows="2" :value="$task->diagnosis" />
                    <x-field label="Work performed" name="work_performed" type="textarea" rows="3" :value="$task->work_performed" />
                    <x-field label="Test result" name="test_result" type="textarea" rows="2" :value="$task->test_result" hint="Needed before you can complete the task." />
                    <x-field label="Labor cost" name="labor_cost" type="number" step="0.01" min="0" :value="$task->labor_cost" required hint="For reports only." />

                    <h3 id="parts">Spare parts used</h3>
                    <x-parts-used :task="$task" editable />
                    <div class="part-row">
                        <x-field label="Part" name="spare_part_id" type="select" :options="$stock" placeholder="Select a part" />
                        <x-field label="Quantity" name="quantity" type="number" min="1" value="1" />
                        <button class="btn btn-quiet" type="submit" formnovalidate formaction="{{ route('tasks.parts.add', $task) }}">Add part</button>
                    </div>

                    <div class="form-buttons">
                        <button class="btn btn-quiet" type="submit">Save progress</button>
                        <button class="btn btn-primary" type="submit" formaction="{{ route('tasks.complete', $task) }}">Mark as complete</button>
                    </div>
                </form>
            @else
                <section class="panel">
                    <h2>Repair record <x-badge :of="$task->status" /></h2>
                    <dl class="facts">
                        <dt>Started</dt><dd>{{ $task->started_at?->format('j M Y H:i') ?? '—' }}</dd>
                        <dt>Finished</dt><dd>{{ $task->ended_at?->format('j M Y H:i') ?? '—' }}</dd>
                        <dt>Diagnosis</dt><dd class="prose">{{ $task->diagnosis ?? '—' }}</dd>
                        <dt>Work performed</dt><dd class="prose">{{ $task->work_performed ?? '—' }}</dd>
                        <dt>Test result</dt><dd class="prose">{{ $task->test_result ?? '—' }}</dd>
                        <dt>Labor cost</dt><dd>{{ number_format($task->labor_cost, 2) }}</dd>
                    </dl>
                    <h3 id="parts">Spare parts used</h3>
                    <x-parts-used :task="$task" />
                </section>
            @endif
        </div>
    </div>
</x-layout>
