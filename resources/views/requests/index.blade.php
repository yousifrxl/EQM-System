@php($isStaff = auth()->user()->hasRole(App\Enums\Role::DepartmentStaff))
<x-layout :title="$isStaff ? 'My Requests' : 'Maintenance Requests'">
    @if ($isStaff)
        <x-slot:actions><a class="btn btn-primary" href="{{ route('requests.create') }}">Report a fault</a></x-slot>
    @endif

    <form class="filters" method="get">
        <x-field class="grow" label="Search" name="q" type="search" :value="request('q')" placeholder="Request number or device" />
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="['open' => 'All not yet repaired'] + App\Enums\RequestStatus::options()" placeholder="All" />
        <x-field label="Priority" name="priority" type="select" :value="request('priority')" :options="App\Enums\Level::options()" placeholder="All" />
        @if ($isStaff)
            <x-field label="Reported by" name="mine" type="select" :value="request('mine')" :options="[1 => 'Me']" placeholder="My department" />
        @else
            <x-field label="Department" name="department" type="select" :value="request('department')" :options="$departments" placeholder="All" />
        @endif
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Request no.</th><th>Equipment</th><th>Reported</th><th>Priority</th><th>Status</th>@unless ($isStaff)<th>Technician</th>@endunless<th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($requests as $item)
                <tr>
                    <td class="code">{{ $item->request_no }}</td>
                    <td>{{ $item->equipment->title() }}<div class="text-muted small">{{ $item->equipment->asset_code }} · {{ $item->equipment->department->name }}</div></td>
                    <td>{{ $item->reported_at->format('j M Y') }}<div class="text-muted small">{{ $item->reporter->full_name }}</div></td>
                    <td><x-badge :of="$item->priority" /></td>
                    <td>
                        <x-badge :of="$item->status" />
                        @if ($item->isWaitingForInfo())<div class="small mt-1"><strong>Information needed</strong></div>@endif
                        @if ($item->wasRejected())<div class="small text-muted mt-1">Rejected</div>@endif
                    </td>
                    @unless ($isStaff)<td>{{ $item->currentTask?->technician->full_name ?? '—' }}</td>@endunless
                    <td class="actions">
                        @if (! $isStaff && $item->status === App\Enums\RequestStatus::Submitted && ! $item->isWaitingForInfo())
                            <form method="post" action="{{ route('review.start', $item) }}">@csrf<button class="btn btn-sm btn-primary" type="submit">Review</button></form>
                        @endif
                        <a class="btn btn-sm btn-quiet" href="{{ route('requests.show', $item) }}">Details</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">{{ request()->query() ? 'No requests match these filters.' : 'No maintenance requests yet.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $requests->links() }}
</x-layout>
