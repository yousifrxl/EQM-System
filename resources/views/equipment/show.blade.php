<x-layout :title="$equipment->title()" :subtitle="$equipment->asset_code.' · '.$equipment->department->name">
    @if (auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
        <x-slot:actions>
            <a class="btn btn-quiet" href="{{ route('equipment.edit', $equipment) }}">Edit</a>
            @if ($equipment->status !== App\Enums\EquipmentStatus::Retired)
                <form method="post" action="{{ route('equipment.retire', $equipment) }}" data-confirm="Retire {{ $equipment->asset_code }}? Its preventive schedules will end. Its history is kept.">
                    @csrf @method('patch')
                    <button class="btn btn-quiet" type="submit">Retire</button>
                </form>
            @endif
        </x-slot>
    @endif

    <div class="row">
        <div class="col-lg-7">
            <section class="panel">
                <h2>Details</h2>
                <dl class="facts">
                    <dt>Status</dt><dd><x-badge :of="$equipment->status" /></dd>
                    <dt>Importance</dt><dd><x-badge :of="$equipment->importance" /></dd>
                    <dt>Location</dt><dd>{{ $equipment->location ?? '—' }}</dd>
                    <dt>Manufacturer</dt><dd>{{ $equipment->manufacturer ?? '—' }}</dd>
                    <dt>Model</dt><dd>{{ $equipment->model ?? '—' }}</dd>
                    <dt>Serial number</dt><dd>{{ $equipment->serial_number ?? '—' }}</dd>
                    <dt>Purchase date</dt><dd>{{ $equipment->purchase_date?->format('j M Y') ?? '—' }}</dd>
                    <dt>Warranty expiry</dt>
                    <dd>{{ $equipment->warranty_expiry?->format('j M Y') ?? '—' }}@if ($equipment->warranty_expiry?->isPast()) <span class="text-muted">(expired)</span>@endif</dd>
                </dl>
            </section>
        </div>
        <div class="col-lg-5">
            @if ($equipment->photo_path)
                <section class="panel"><img class="device-photo" src="{{ route('equipment.photo', $equipment) }}" alt="Photo of {{ $equipment->title() }}"></section>
            @endif
            <section class="panel">
                <h2>Preventive maintenance</h2>
                @forelse ($schedules as $schedule)
                    <p>{{ $schedule->title }}, every {{ $schedule->interval_days }} days<br>
                        <span class="text-muted">Next due {{ $schedule->next_due_date->format('j M Y') }} · {{ $schedule->technician->full_name }}</span>
                        <x-badge :of="$schedule->currentStatus()" /></p>
                @empty
                    <p class="text-muted">No active schedule.</p>
                @endforelse
            </section>
        </div>
    </div>

    <section class="panel">
        <h2>Maintenance history</h2>
        <x-history :entries="$history" />
    </section>
</x-layout>
