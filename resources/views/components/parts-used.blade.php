@props(['task', 'editable' => false])
@if ($task->parts->isEmpty())
    <p class="none">None.</p>
@else
    <div class="scroll"><table>
        <thead><tr><th>Part</th><th class="number">Quantity</th><th class="number">Cost</th>@if ($editable)<th><span class="visually-hidden">Actions</span></th>@endif</tr></thead>
        <tbody>
        @foreach ($task->parts as $part)
            <tr>
                <td>{{ $part->name }} <span class="quiet">{{ $part->part_number }}</span></td>
                <td class="number">{{ $part->pivot->quantity_used }}</td>
                <td class="number">{{ number_format($part->pivot->lineCost(), 2) }}</td>
                @if ($editable)
                    <td><button class="plain" type="submit" formnovalidate formaction="{{ route('tasks.parts.remove', [$task, $part]) }}" aria-label="Remove {{ $part->name }} and return it to stock">Remove</button></td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table></div>
@endif
