<x-layout title="My Tasks">
    <ul class="tabs">
        <li><a href="{{ route('tasks.index') }}" @class(['active' => ! $finished])>To do</a></li>
        <li><a href="{{ route('tasks.index', ['show' => 'finished']) }}" @class(['active' => $finished])>Finished</a></li>
    </ul>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Request no.</th><th>Equipment</th><th>Fault</th><th>Priority</th><th>{{ $finished ? 'Finished' : 'Target' }}</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($tasks as $task)
                <tr>
                    <td class="code">{{ $task->request->request_no }}</td>
                    <td>{{ $task->request->equipment->title() }}<div class="text-muted small">{{ $task->request->equipment->department->name }}{{ $task->request->equipment->location ? ' · '.$task->request->equipment->location : '' }}</div></td>
                    <td>{{ Str::limit($task->request->description, 70) }}</td>
                    <td><x-badge :of="$task->request->priority" /></td>
                    <td>{{ ($finished ? $task->ended_at : $task->target_completion_date)?->format('j M Y') ?? '—' }}
                        @if (! $finished && $task->target_completion_date?->lt(today()))<div class="small"><strong>Late</strong></div>@endif</td>
                    <td><x-badge :of="$task->status" /></td>
                    <td class="actions"><a class="btn btn-sm btn-quiet" href="{{ route('tasks.show', $task) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">{{ $finished ? 'No finished tasks yet.' : 'You have no open tasks.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $tasks->links() }}
</x-layout>
