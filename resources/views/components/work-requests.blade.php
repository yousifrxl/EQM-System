@props(['title', 'work', 'all' => null])
<x-work :title="$title" :work="$work" :all="$all">
    <thead><tr><th>Device</th><th>Fault</th><th>Status</th><th>Reported</th></tr></thead>
    <tbody>
    @foreach ($work['rows'] as $item)
        <tr>
            <td><x-cell :title="$item->equipment->title()" :href="route('requests.show', $item)" :sub="[$item->request_no, $item->equipment->department->name]" /></td>
            <td class="long">{{ Str::limit($item->description, 120) }}</td>
            <td><x-request-status :request="$item" /></td>
            <td class="fixed">{{ $item->reported_at->format('j M Y') }}</td>
        </tr>
    @endforeach
    </tbody>
</x-work>
