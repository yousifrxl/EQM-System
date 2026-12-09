@props(['title', 'work', 'all' => null, 'pulse' => [], 'key' => false, 'hint' => null])
<x-work :title="$title" :work="$work" :all="$all" :hint="$hint">
    <thead class="visually-hidden"><tr><th>Device</th><th>Fault</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($work['rows'] as $item)
        <tr>
            <td><x-cell :title="$item->equipment->title()" :href="route('requests.show', $item)" :sub="[$item->request_no, $item->equipment->asset_code, $item->equipment->department->name]" :pulse="$pulse[$item->equipment_id] ?? []" /></td>
            <td class="long">{{ Str::limit($item->description, 140) }}</td>
            <td class="end"><x-request-status :request="$item" /><small>Reported {{ $item->reported_at->format('j M') }}</small></td>
        </tr>
    @endforeach
    </tbody>
    <x-slot:after>@if ($key)<x-pulse-key />@endif</x-slot>
</x-work>
