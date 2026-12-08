@props(['task', 'editable' => false])
@if ($task->parts->isEmpty())
    <p class="text-muted">No parts recorded.</p>
@else
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Part</th><th class="num">Quantity</th><th class="num">Cost</th>@if ($editable)<th><span class="visually-hidden">Actions</span></th>@endif</tr></thead>
            <tbody>
            @foreach ($task->parts as $part)
                <tr>
                    <td>{{ $part->name }} <span class="text-muted">{{ $part->part_number }}</span></td>
                    <td class="num">{{ $part->pivot->quantity_used }}</td>
                    <td class="num">{{ number_format($part->pivot->lineCost(), 2) }}</td>
                    @if ($editable)
                        <td class="actions"><button class="btn btn-sm btn-quiet" type="submit" formnovalidate formaction="{{ route('tasks.parts.remove', [$task, $part]) }}" aria-label="Remove {{ $part->name }} and return it to stock">Remove</button></td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
