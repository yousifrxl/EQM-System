@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    $viewer = auth()->user();
    $device = $request->equipment;
    $task = $request->currentTask;
    $pulse = app(App\Services\MaintenancePulse::class)->for([$device->id])[$device->id] ?? [];
@endphp
<x-layout intro="Everything about this fault: how far it has got, the repair, and who did what and when." :title="$device->title()" :subtitle="$request->request_no">
    <x-slot:state><x-request-status :request="$request" /></x-slot>
    <x-slot:actions>
        @if ($viewer->hasRole(Role::MaintenanceOfficer))
            @switch ($request->status)
                @case (RequestStatus::Submitted)
                    <form method="post" action="{{ route('review.start', $request) }}">@csrf<button class="main" type="submit">Start review</button></form>
                    @break
                @case (RequestStatus::UnderReview)
                    <a class="button main" href="{{ route('review.edit', $request) }}">Continue review</a>
                    @break
                @case (RequestStatus::Assigned)
                @case (RequestStatus::InProgress)
                    <a class="button" href="{{ route('review.edit', $request) }}">Reassign</a>
                    @break
                @case (RequestStatus::Complete)
                    <a class="button" href="{{ route('review.edit', $request) }}">Send back for repair</a>
                    @break
            @endswitch
        @endif
        @can('close', $request)
            <form method="post" action="{{ route('requests.close', $request) }}" data-confirm="Confirm that the device works and close {{ $request->request_no }}?">
                @csrf @method('patch')
                <button class="main" type="submit">Confirm and close request</button>
            </form>
        @endcan
    </x-slot>

    <section>
        <h2>Progress</h2>
        <p class="hint">Each step this request has passed, with its date and time.</p>
        <x-progress :request="$request" />
    </section>

    @if ($request->wasRejected())
        <p class="message">Closed without a repair. Reason: {{ $request->latestLog?->note }}</p>
    @elseif ($request->isWaitingForInfo())
        <p class="message">The maintenance officer asks: <strong>{{ $request->latestLog->note }}</strong></p>
    @endif

    <div class="split">
        <aside aria-labelledby="details-heading">
            <h2 id="details-heading">Details</h2>
            <dl>
                <x-fact label="Priority"><x-priority :request="$request" /></x-fact>
                <x-fact label="Technician">{{ $task?->technician->full_name }}</x-fact>
                <x-fact label="Finish by">{{ $task?->target_completion_date?->format('j M Y') }}</x-fact>
                <x-fact label="Where">{{ collect([$device->department->name, $device->location])->filter()->implode(', ') }}</x-fact>
                <x-fact label="Device">@if ($viewer->hasRole(Role::DepartmentStaff)){{ $device->asset_code }}@else<a href="{{ route('equipment.show', $device) }}">{{ $device->asset_code }}</a>@endif</x-fact>
                <x-fact label="Reported">{{ $request->reporter->full_name }}, {{ $request->reported_at->format('j M Y, H:i') }}</x-fact>
            </dl>
            <div class="aside-pulse"><p class="quiet">This device, last 6 months</p><x-pulse :events="$pulse" /><x-pulse-key /></div>
        </aside>
        <div>
            @can('respond', $request)
                <section>
                    <h2>Your answer</h2>
                    <form method="post" action="{{ route('requests.respond', $request) }}" enctype="multipart/form-data">
                        @csrf
                        <x-field label="Answer" name="answer" type="textarea" rows="4" maxlength="500" required />
                        <x-photo-upload label="More photos" />
                        <div class="buttons"><button class="main" type="submit">Send answer</button></div>
                    </form>
                </section>
            @endcan

            <section>
                <h2>Fault</h2>
                <p class="lead-text">{{ $request->description }}</p>
                <x-photos :attachments="$request->attachments" />
            </section>

            @if ($task && ! $request->wasRejected())
                <section>
                    <h2>Repair</h2>
                    @if ($task->work_performed)
                        <dl>
                            <x-fact label="Work done">{{ $task->work_performed }}</x-fact>
                            <x-fact label="Test result">{{ $task->test_result }}</x-fact>
                        </dl>
                    @else
                        <p class="none">No work recorded yet.</p>
                    @endif
                </section>
            @endif

            @if ($request->tasks->count() > 1)
                <section>
                    <h2>Earlier assignments</h2>
                    <div class="scroll"><table>
                        <thead><tr><th>Assigned</th><th>Work done</th><th>Technician</th></tr></thead>
                        <tbody>
                        @foreach ($request->tasks->sortBy('id')->slice(0, -1) as $earlier)
                            <tr><td class="fixed">{{ $earlier->assigned_at->format('j M Y, H:i') }}</td><td class="long">{{ $earlier->work_performed ?? 'Given to another technician' }}</td><td class="fixed">{{ $earlier->technician->full_name }}</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </section>
            @endif

            <section>
                <h2>Log</h2>
                <div class="scroll"><table>
                    <thead><tr><th>Time</th><th>Status</th><th>By</th></tr></thead>
                    <tbody>
                    @foreach ($request->statusLogs as $log)
                        <tr><td class="fixed">{{ $log->changed_at->format('j M Y, H:i') }}</td><td class="long"><x-status :of="$log->new_status" />@if ($log->note)<div class="quiet">{{ $log->note }}</div>@endif</td><td class="fixed">{{ $log->actor->full_name }}</td></tr>
                    @endforeach
                    </tbody>
                </table></div>
            </section>
        </div>
    </div>
</x-layout>
