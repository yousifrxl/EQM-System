{{-- Rows built by App\Services\EquipmentHistory --}}
@props(['entries', 'requests' => false])
@if (count($entries) === 0)
    <p class="none">No earlier work recorded.</p>
@else
    <div class="scroll"><table>
        <thead><tr><th>Date</th><th>Work</th><th>Technician</th>@if ($requests)<th>Request</th>@endif</tr></thead>
        <tbody>
        @foreach ($entries as $entry)
            <tr>
                <td class="fixed">{{ $entry['date']->format('j M Y') }}</td>
                <td class="long"><div class="cell">
                    <span>{{ $entry['fault'] ?: $entry['type'].' maintenance' }}</span>
                    {{ $entry['work'] }}
                    @if ($entry['parts'])<small>Parts: {{ $entry['parts'] }}</small>@endif
                </div></td>
                <td class="fixed">{{ $entry['technician'] }}</td>
                @if ($requests)
                    <td class="fixed">
                        @if ($entry['request'])
                            @if (auth()->user()->hasRole(App\Enums\Role::Technician)){{ $entry['request']->request_no }}@else<a href="{{ route('requests.show', $entry['request']) }}">{{ $entry['request']->request_no }}</a>@endif
                            <br><x-status :of="$entry['status']" />
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table></div>
@endif
