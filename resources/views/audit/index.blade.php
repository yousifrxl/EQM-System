<x-layout title="Audit Log" subtitle="Who changed what, and when. Entries cannot be edited or deleted.">
    <form class="filters" method="get">
        <x-field label="User" name="actor" type="select" :value="request('actor')" :options="$actors" placeholder="All users" />
        <x-field label="Action" name="action" type="select" :value="request('action')" :options="$actions" placeholder="All actions" />
        <x-field label="From" name="from" type="date" :value="request('from')" />
        <x-field label="To" name="to" type="date" :value="request('to')" />
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Before</th><th>After</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="code">{{ $log->occurred_at->format('j M Y H:i') }}</td>
                    <td>{{ $log->actor?->full_name ?? 'System' }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ Str::headline($log->entity_type) }} #{{ $log->entity_id }}</td>
                    @foreach ([$log->old_values, $log->new_values] as $values)
                        <td>
                            @forelse ($values ?? [] as $field => $value)
                                <div><span class="text-muted">{{ Str::headline($field) }}:</span> {{ is_scalar($value) ? $value : ($value === null ? 'empty' : json_encode($value)) }}</div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No entries match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</x-layout>
