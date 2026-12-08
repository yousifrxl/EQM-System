@props(['report'])
@php
    $text = ['equipment', 'department', 'number', 'part', 'flag'];
    $whole = ['faults', 'count', 'outages', 'quantity', 'repairs', 'stock'];
    // Every number in a column has the same number of decimals, so the column lines up.
    $show = fn (string $key, $value) => match (true) {
        $value === null => '—',
        in_array($key, $text) => $value,
        default => number_format($value, in_array($key, $whole) ? 0 : 2),
    };
@endphp
<div class="table-wrap">
    <table class="table">
        <thead><tr>@foreach ($report['columns'] as $key => $label)<th @class(['num' => ! in_array($key, $text)])>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($report['rows'] as $row)
            <tr>
                @foreach ($report['columns'] as $key => $label)
                    <td @class(['num' => ! in_array($key, $text)])>
                        @if ($key === 'flag') @if ($row['flag'])<x-badge tone="danger" :label="$row['flag']" />@endif
                        @else {{ $show($key, $row[$key]) }} @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($report['columns']) }}" class="empty">Nothing was recorded for these filters.</td></tr>
        @endforelse
        </tbody>
        @if ($report['rows']->isNotEmpty())
            <tfoot><tr>@foreach ($report['columns'] as $key => $label)<td @class(['num' => ! in_array($key, $text)])>{{ array_key_exists($key, $report['totals']) ? $show($key, $report['totals'][$key]) : '' }}</td>@endforeach</tr></tfoot>
        @endif
    </table>
</div>
