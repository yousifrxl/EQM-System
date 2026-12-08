@php
    use App\Enums\Level;
    use App\Enums\RequestStatus;
    $isNew = $request->status === RequestStatus::UnderReview;
    $task = $request->currentTask;
@endphp
<x-layout :title="$isNew ? 'Review Request & Assign Technician' : 'Reassign Request'" :subtitle="$request->request_no">
    <div class="row">
        <div class="col-lg-6">
            <section class="panel">
                <h2>{{ $request->request_no }} <x-badge :of="$request->status" /></h2>
                <dl class="facts">
                    <dt>Equipment</dt><dd><a href="{{ route('equipment.show', $request->equipment) }}">{{ $request->equipment->title() }}</a> ({{ $request->equipment->department->name }})</dd>
                    <dt>Reported by</dt><dd>{{ $request->reporter->full_name }}, {{ $request->reported_at->format('j M Y H:i') }}</dd>
                    <dt>Device</dt><dd>{{ $request->downtime_start ? 'Cannot be used' : 'Still usable' }}</dd>
                    <dt>Importance</dt><dd><x-badge :of="$request->equipment->importance" /></dd>
                    <dt>Alternatives</dt>
                    <dd>
                        @forelse ($alternatives as $alternative)
                            <div>{{ $alternative->title() }}, {{ $alternative->department->name }}{{ $alternative->location ? ' · '.$alternative->location : '' }}</div>
                        @empty
                            <strong>No similar device is available</strong>
                        @endforelse
                    </dd>
                </dl>
                <h3>Fault description</h3>
                <p class="prose">{{ $request->description }}</p>
                @foreach ($request->statusLogs->whereNotNull('note') as $log)
                    <p class="prose notice notice-neutral">{{ $log->note }}</p>
                @endforeach
                <x-photos :attachments="$request->attachments" />
                <h3>Device history</h3>
                <x-history :entries="$history" compact />
            </section>
        </div>
        <div class="col-lg-6">
            <form class="panel" method="post" action="{{ route('review.assign', $request) }}">
                @csrf
                <input type="hidden" name="seen_status" value="{{ $request->status->value }}">
                <h2>Assessment</h2>
                @unless ($isNew)
                    <p class="text-muted">Now with {{ $task->technician->full_name }}. A new assignment starts a new task; the current one stays in the history.</p>
                    <x-field label="Reason" name="reason" type="textarea" rows="2" maxlength="500" required />
                @endunless
                <x-field label="Impact on medical services" name="service_impact" type="select" :value="$request->service_impact" :options="Level::options()" placeholder="How much do services suffer without this device?" required data-suggestions="{{ json_encode($suggestions) }}" />
                <x-field label="Priority" name="priority" type="select" :value="$request->priority" :options="Level::options()" placeholder="Select a priority" required />
                <p class="form-text" id="suggested-priority" role="status" hidden>Suggested: <strong></strong>, from device importance, impact and alternatives. You decide.</p>
                <x-field label="Assign technician" name="technician_id" type="select" :value="$task?->technician_id" :options="$technicians" placeholder="Select a technician" required />
                <x-field label="Target completion" name="target_completion_date" type="date" min="{{ today()->toDateString() }}" />
                <x-field label="Instructions" name="instructions" type="textarea" rows="3" maxlength="2000" :value="$task?->instructions" />
                <button class="btn btn-primary" type="submit">{{ $isNew ? 'Assign' : 'Reassign' }}</button>
                <a class="btn btn-quiet" href="{{ route('requests.show', $request) }}">Cancel</a>
            </form>
            @if ($isNew)
                <form class="panel" method="post" action="{{ route('review.info', $request) }}">
                    @csrf
                    <h2>Not ready to assign?</h2>
                    <x-field label="Message to the reporter" name="note" type="textarea" rows="2" maxlength="500" required />
                    <div class="form-buttons">
                        <button class="btn btn-quiet" type="submit">Request information</button>
                        <button class="btn btn-quiet" type="submit" formaction="{{ route('review.reject', $request) }}">Reject and close</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-layout>
