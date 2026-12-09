@php($pulse = app(App\Services\MaintenancePulse::class)->for($tasks->pluck('request.equipment_id')))
<x-layout intro="Repairs assigned to you. Open one to record what you found and what you did." title="Repairs">
    <section class="list">
    <nav class="tabs" aria-label="Repairs">
        <a href="{{ route('tasks.index') }}" @unless ($finished) aria-current="page" @endunless>Open</a>
        <a href="{{ route('tasks.index', ['show' => 'finished']) }}" @if ($finished) aria-current="page" @endif>Finished</a>
    </nav>
    @if ($tasks->isEmpty())
        <p class="none">{{ $finished ? 'No finished repairs yet.' : 'You have no open repairs.' }}</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Device</th><th>Fault</th><th>Priority</th><th>Status</th><th>{{ $finished ? 'Finished' : 'Finish by' }}</th></tr></thead>
            <tbody>
            @foreach ($tasks as $task)
                @php($device = $task->request->equipment)
                @php($late = ! $finished && $task->target_completion_date?->lt(today()))
                <tr>
                    <td><x-cell :title="$device->title()" :href="route('tasks.show', $task)" :sub="[$task->request->request_no, $device->department->name, $device->location]" :pulse="$pulse[$device->id] ?? []" /></td>
                    <td class="long">{{ Str::limit($task->request->description, 120) }}</td>
                    <td><x-priority :request="$task->request" /></td>
                    <td><x-status :of="$task->status" /></td>
                    <td @class(['fixed', 'urgent' => $late])>{{ ($finished ? $task->ended_at : $task->target_completion_date)?->format('j M Y') }}{{ $late ? ', late' : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <x-pulse-key />
    @endif
    {{ $tasks->links() }}
    </section>
</x-layout>
