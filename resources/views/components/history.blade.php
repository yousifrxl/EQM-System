{{-- Rows built by App\Services\EquipmentHistory --}}
@props(['entries', 'requests' => false])
@if (count($entries) === 0)
    <p class="none">No earlier work recorded.</p>
@else
    <div class="scroll"><table>
        <thead><tr><th>Date</th><th>Type</th><th>Fault</th><th>Work done</th><th>Parts</th><th>Technician</th>@if ($requests)<th>Request</th>@endif</tr></thead>
        <tbody>
        @foreach ($entries as $entry)
            <tr>
                <td class="fixed">{{ $entry['date']->format('j M Y') }}</td>
                <td>{{ $entry['type'] }}</td>
                <td class="long">{{ $entry['fault'] }}</td>
                <td class="long">{{ $entry['work'] }}</td>
                <td>{{ $entry['parts'] }}</td>
                <td>{{ $entry['technician'] }}</td>
                @if ($requests)
                    <td class="fixed">
                        @if ($entry['request'])
                            @if (auth()->user()->hasRole(App\Enums\Role::Technician)){{ $entry['request']->request_no }}@else<a href="{{ route('requests.show', $entry['request']) }}">{{ $entry['request']->request_no }}</a>@endif
                            <span class="quiet">{{ $entry['status']->label() }}</span>
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table></div>
@endif
