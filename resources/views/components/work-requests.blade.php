@props(['title', 'work', 'all' => null])
<x-work :title="$title" :work="$work" :all="$all">
    <thead><tr><th>Request</th><th>Reported</th><th>Device</th><th>Department</th><th>Fault</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($work['rows'] as $item)
        <tr>
            <td class="fixed"><a href="{{ route('requests.show', $item) }}">{{ $item->request_no }}</a></td>
            <td class="fixed">{{ $item->reported_at->format('j M Y') }}</td>
            <td>{{ $item->equipment->title() }} <span class="quiet">{{ $item->equipment->asset_code }}</span></td>
            <td>{{ $item->equipment->department->name }}</td>
            <td class="long">{{ Str::limit($item->description, 120) }}</td>
            <td>{{ $item->status === App\Enums\RequestStatus::Submitted && $item->isWaitingForInfo() ? 'Waiting for information' : $item->status->label() }}</td>
        </tr>
    @endforeach
    </tbody>
</x-work>
