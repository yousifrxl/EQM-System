{{-- Timeline rows built by App\Services\EquipmentHistory --}}
@props(['entries', 'compact' => false])
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Date</th><th>Type</th><th>Technician</th><th>Summary</th>@unless ($compact)<th>Parts used</th><th>Request</th>@endunless</tr></thead>
        <tbody>
        @forelse ($entries as $entry)
            <tr>
                <td class="code">{{ $entry['date']->format('j M Y') }}</td>
                <td>{{ $entry['type'] }}</td>
                <td>{{ $entry['technician'] ?? '—' }}</td>
                <td>
                    @if ($entry['fault'])<div>{{ $entry['fault'] }}</div>@endif
                    @if ($entry['work'])<div @class(['text-muted' => $entry['fault']])>{{ $entry['work'] }}</div>@endif
                </td>
                @unless ($compact)
                    <td>{{ $entry['parts'] ?: '—' }}</td>
                    <td>
                        @if ($entry['request'])
                            @if (Route::has('requests.show') && ! auth()->user()->hasRole(App\Enums\Role::Technician))
                                <a class="code" href="{{ route('requests.show', $entry['request']) }}">{{ $entry['request']->request_no }}</a>
                            @else
                                <span class="code">{{ $entry['request']->request_no }}</span>
                            @endif
                            <x-badge :of="$entry['status']" />
                        @else — @endif
                    </td>
                @endunless
            </tr>
        @empty
            <tr><td colspan="{{ $compact ? 4 : 6 }}" class="empty">No maintenance recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
