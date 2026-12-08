<x-layout :title="$finished ? 'Finished repairs' : 'My repairs'">
    <x-slot:actions>@if ($finished)<a href="{{ route('tasks.index') }}">Open repairs</a>@else<a href="{{ route('tasks.index', ['show' => 'finished']) }}">Finished repairs</a>@endif</x-slot>
    @if ($tasks->isEmpty())
        <p class="none">{{ $finished ? 'No finished repairs yet.' : 'You have no open repairs.' }}</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Request</th><th>Device</th><th>Where</th><th>Fault</th><th>Priority</th><th>{{ $finished ? 'Finished' : 'Finish by' }}</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($tasks as $task)
                @php($device = $task->request->equipment)
                @php($late = ! $finished && $task->target_completion_date?->lt(today()))
                <tr>
                    <td class="fixed"><a href="{{ route('tasks.show', $task) }}">{{ $task->request->request_no }}</a></td>
                    <td>{{ $device->title() }} <span class="quiet">{{ $device->asset_code }}</span></td>
                    <td>{{ collect([$device->department->name, $device->location])->filter()->implode(', ') }}</td>
                    <td class="long">{{ Str::limit($task->request->description, 120) }}</td>
                    <td><x-priority :request="$task->request" /></td>
                    <td class="fixed">@if ($late)<b class="urgent">{{ $task->target_completion_date->format('j M Y') }}, late</b>@else{{ ($finished ? $task->ended_at : $task->target_completion_date)?->format('j M Y') }}@endif</td>
                    <td>{{ $task->status->label() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $tasks->links() }}
</x-layout>
