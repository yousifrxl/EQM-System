@php
    use App\Enums\Level;
    use App\Enums\RequestStatus;
    $isNew = $request->status === RequestStatus::UnderReview;
    $task = $request->currentTask;
    $device = $request->equipment;
    $pulse = app(App\Services\MaintenancePulse::class)->for([$device->id])[$device->id] ?? [];
@endphp
<x-layout intro="Decide how urgent this fault is and who repairs it, or send it back to the reporter." :title="($isNew ? 'Review: ' : 'Reassign: ').$device->title()" :subtitle="$request->request_no">
    <x-slot:state><x-status :of="$request->status" /></x-slot>
    <div class="split">
        <aside aria-labelledby="details-heading">
            <h2 id="details-heading">Details</h2>
            <dl>
                <x-fact label="Importance">{{ $device->importance->label() }}</x-fact>
                <x-fact label="Can the device be used?">{{ $request->downtime_start ? 'No' : 'Yes' }}</x-fact>
                <x-fact label="Can be replaced by">@forelse ($alternatives as $other){{ $other->title() }} {{ $other->asset_code }}, {{ collect([$other->department->name, $other->location])->filter()->implode(', ') }}@unless ($loop->last)<br>@endunless @empty<b>No similar device is available</b>@endforelse</x-fact>
                <x-fact label="Where">{{ collect([$device->department->name, $device->location])->filter()->implode(', ') }}</x-fact>
                <x-fact label="Device"><a href="{{ route('equipment.show', $device) }}">{{ $device->asset_code }}</a></x-fact>
                <x-fact label="Reported">{{ $request->reporter->full_name }}, {{ $request->reported_at->format('j M, H:i') }}</x-fact>
            </dl>
            <div class="aside-pulse"><p class="quiet">This device, last 6 months</p><x-pulse :events="$pulse" /><x-pulse-key /></div>
        </aside>
        <div>
            <section>
                <h2>Fault</h2>
                <p class="lead-text">{{ $request->description }}</p>
                @foreach ($request->statusLogs->whereNotNull('note') as $log)
                    <p class="text"><span class="quiet">{{ $log->changed_at->format('j M, H:i') }}:</span> {{ $log->note }}</p>
                @endforeach
                <x-photos :attachments="$request->attachments" />
            </section>

            <section>
                <h2>Assessment</h2>
                <form method="post" action="{{ route('review.assign', $request) }}">
                    @csrf
                    <input type="hidden" name="seen_status" value="{{ $request->status->value }}">
                    @unless ($isNew)
                        <p>Now with {{ $task->technician->full_name }}. Their record stays in the history.</p>
                    @endunless
                    <div class="fields">
                        @unless ($isNew)<x-field label="Reason" name="reason" type="textarea" rows="2" maxlength="500" required />@endunless
                        <x-field label="Effect on services" name="service_impact" type="select" :value="$request->service_impact" :options="Level::options()" placeholder="Choose" required data-suggestions="{{ json_encode($suggestions) }}" />
                        <div>
                            <x-field label="Priority" name="priority" type="select" :value="$request->priority" :options="Level::options()" placeholder="Choose" required />
                            <p class="quiet suggestion" id="suggested-priority" role="status" hidden>Suggested: <strong></strong></p>
                        </div>
                        <x-field label="Technician" name="technician_id" type="select" :value="$task?->technician_id" :options="$technicians" placeholder="Choose" required />
                        <x-field label="Finish by" name="target_completion_date" type="date" min="{{ today()->toDateString() }}" />
                        <x-field label="Instructions" name="instructions" type="textarea" maxlength="2000" :value="$task?->instructions" />
                    </div>
                    <div class="buttons">
                        <button class="main" type="submit">{{ $isNew ? 'Assign' : 'Reassign' }}</button>
                        <a class="button" href="{{ route('requests.show', $request) }}">Cancel</a>
                    </div>
                </form>
            </section>

            @if ($isNew)
                <section>
                    <h2>Return to the reporter</h2>
                    <form method="post" action="{{ route('review.info', $request) }}">
                        @csrf
                        <x-field label="Question or reason" name="note" type="textarea" rows="2" maxlength="500" required />
                        <div class="buttons">
                            <button type="submit">Request information</button>
                            <button type="submit" formaction="{{ route('review.reject', $request) }}">Reject and close</button>
                        </div>
                    </form>
                </section>
            @endif

            <section>
                <h2>Earlier work on this device</h2>
                <x-history :entries="$history" />
            </section>
        </div>
    </div>
</x-layout>
