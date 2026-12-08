@php($isStaff = auth()->user()->hasRole(App\Enums\Role::DepartmentStaff))
<x-layout :title="$isStaff ? 'Requests from my department' : 'Maintenance requests'">
    @if ($isStaff)
        <x-slot:actions><a class="button main" href="{{ route('requests.create') }}">Report a fault</a></x-slot>
    @endif
    <form class="filters" method="get">
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="['open' => 'Not repaired yet'] + App\Enums\RequestStatus::options()" placeholder="All" />
        <x-field label="Priority" name="priority" type="select" :value="request('priority')" :options="App\Enums\Level::options()" placeholder="All" />
        @if ($isStaff)
            <x-field label="Reported by" name="mine" type="select" :value="request('mine')" :options="[1 => 'Me']" placeholder="Anyone" />
        @else
            <x-field label="Department" name="department" type="select" :value="request('department')" :options="$departments" placeholder="All" />
        @endif
        <x-field label="Number or device" name="q" type="search" :value="request('q')" />
        <button type="submit">Find</button>
    </form>
    @if ($requests->isEmpty())
        <p class="none">No requests found.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Request</th><th>Reported</th><th>Device</th>@unless ($isStaff)<th>Department</th>@endunless<th>Fault</th><th>Priority</th><th>Status</th><th>Technician</th></tr></thead>
            <tbody>
            @foreach ($requests as $item)
                <tr @class(['past' => $item->status === App\Enums\RequestStatus::Closed])>
                    <td class="fixed"><a href="{{ route('requests.show', $item) }}">{{ $item->request_no }}</a></td>
                    <td class="fixed">{{ $item->reported_at->format('j M Y') }}</td>
                    <td>{{ $item->equipment->title() }} <span class="quiet">{{ $item->equipment->asset_code }}</span></td>
                    @unless ($isStaff)<td>{{ $item->equipment->department->name }}</td>@endunless
                    <td class="long">{{ Str::limit($item->description, 120) }}</td>
                    <td><x-priority :request="$item" /></td>
                    <td>@if ($item->isWaitingForInfo())<b>Waiting for information</b>@else{{ $item->wasRejected() ? 'Rejected' : $item->status->label() }}@endif</td>
                    <td>{{ $item->currentTask?->technician->full_name }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $requests->links() }}
</x-layout>
