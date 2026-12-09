<x-layout intro="Every change made in the system: who did what, and when. Entries cannot be changed." title="Audit log">
    <section class="list">
    <x-filters>
        <x-field label="User" name="actor" type="select" :value="request('actor')" :options="$actors" placeholder="All" />
        <x-field label="Action" name="action" type="select" :value="request('action')" :options="$actions" placeholder="All" />
        <x-field label="From" name="from" type="date" :value="request('from')" />
        <x-field label="To" name="to" type="date" :value="request('to')" />
    </x-filters>
    @if ($logs->isEmpty())
        <p class="none">No entries found. <a href="{{ route('audit.index') }}">Show all entries</a></p>
    @else
        <div class="scroll"><table>
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Record</th><th>Before</th><th>After</th></tr></thead>
            <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td class="fixed">{{ $log->occurred_at->format('j M Y, H:i') }}</td>
                    <td class="fixed">{{ $log->actor?->full_name ?? 'System' }}</td>
                    <td>{{ $log->action }}</td>
                    <td>{{ Str::headline($log->entity_type) }} {{ $log->entity_id }}</td>
                    @foreach ([$log->old_values, $log->new_values] as $values)
                        <td class="long">
                            @foreach ($values ?? [] as $field => $value)
                                <div><span class="quiet">{{ Str::headline($field) }}:</span> {{ is_scalar($value) ? $value : ($value === null ? 'empty' : json_encode($value)) }}</div>
                            @endforeach
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $logs->links() }}
    </section>
</x-layout>
