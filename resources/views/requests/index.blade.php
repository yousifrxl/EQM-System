@php($isStaff = auth()->user()->hasRole(App\Enums\Role::DepartmentStaff))
@php($pulse = app(App\Services\MaintenancePulse::class)->for($requests->pluck('equipment_id')))
<x-layout :intro="$isStaff ? 'Faults reported in your department and where each repair stands.' : 'Every reported fault. Open one to review it, assign a technician or follow the repair.'" title="Requests" :subtitle="$isStaff ? auth()->user()->department?->name : null">
    @if ($isStaff)
        <x-slot:actions><a class="button main" href="{{ route('requests.create') }}">Report a fault</a></x-slot>
    @endif
    <section class="list">
    <x-filters>
        <x-field label="Number or device" name="q" type="search" :value="request('q')" />
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="['open' => 'Not repaired yet'] + App\Enums\RequestStatus::options()" placeholder="All" />
        <x-field label="Priority" name="priority" type="select" :value="request('priority')" :options="App\Enums\Level::options()" placeholder="All" />
        @if ($isStaff)
            <x-field label="Reported by" name="mine" type="select" :value="request('mine')" :options="[1 => 'Me']" placeholder="Anyone" />
        @else
            <x-field label="Department" name="department" type="select" :value="request('department')" :options="$departments" placeholder="All" />
        @endif
    </x-filters>
    @if ($requests->isEmpty())
        <p class="none">No requests found.@if (request()->query()) <a href="{{ route('requests.index') }}">Show all requests</a>@elseif ($isStaff) <a href="{{ route('requests.create') }}">Report a fault</a>@endif</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Device</th><th>Fault</th><th>Priority</th><th>Status</th><th>Technician</th><th>Reported</th></tr></thead>
            <tbody>
            @foreach ($requests as $item)
                <tr @class(['past' => $item->status === App\Enums\RequestStatus::Closed])>
                    <td class="fixed"><x-cell :title="$item->equipment->title()" :href="route('requests.show', $item)" :sub="[$item->request_no, $isStaff ? $item->equipment->asset_code : $item->equipment->department->name]" :pulse="$pulse[$item->equipment_id] ?? []" /></td>
                    <td class="long">{{ Str::limit($item->description, 120) }}</td>
                    <td><x-priority :request="$item" /></td>
                    <td><x-request-status :request="$item" /></td>
                    <td class="fixed">{{ $item->currentTask?->technician->full_name }}</td>
                    <td class="fixed">{{ $item->reported_at->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <x-pulse-key />
    @endif
    {{ $requests->links() }}
    </section>
</x-layout>
