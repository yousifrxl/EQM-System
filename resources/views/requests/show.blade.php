@php
    use App\Enums\RequestStatus;
    use App\Enums\Role;
    $viewer = auth()->user();
    $device = $request->equipment;
    $task = $request->currentTask;
@endphp
<x-layout :title="'Request '.$request->request_no" :subtitle="$request->wasRejected() ? 'Rejected' : $request->status->label()">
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

    <x-progress :request="$request" />

    @if ($request->wasRejected())
        <p class="message note">Closed without a repair. Reason: {{ $request->latestLog?->note }}</p>
    @elseif ($request->isWaitingForInfo())
        <p class="message note">The maintenance officer asks: <strong>{{ $request->latestLog->note }}</strong></p>
    @endif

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
        <h2>Device</h2>
        <dl>
            <x-fact label="Device">@if ($viewer->hasRole(Role::DepartmentStaff)){{ $device->title() }}@else<a href="{{ route('equipment.show', $device) }}">{{ $device->title() }}</a>@endif {{ $device->asset_code }}</x-fact>
            <x-fact label="Where">{{ collect([$device->department->name, $device->location])->filter()->implode(', ') }}</x-fact>
        </dl>
    </section>

    <section>
        <h2>Fault</h2>
        <dl>
            <x-fact label="Description">{{ $request->description }}</x-fact>
            <x-fact label="Reported">{{ $request->reported_at->format('j M Y, H:i') }} by {{ $request->reporter->full_name }}</x-fact>
            <x-fact label="Priority"><x-priority :request="$request" /></x-fact>
        </dl>
        <x-photos :attachments="$request->attachments" />
    </section>

    @unless ($request->wasRejected())
        <section>
            <h2>Repair</h2>
            @if ($task)
                <dl>
                    <x-fact label="Technician">{{ $task->technician->full_name }}</x-fact>
                    <x-fact label="Finish by">{{ $task->target_completion_date?->format('j M Y') }}</x-fact>
                    <x-fact label="Work done">{{ $task->work_performed }}</x-fact>
                    <x-fact label="Test result">{{ $task->test_result }}</x-fact>
                </dl>
            @else
                <p class="none">Not assigned yet.</p>
            @endif
        </section>
    @endunless

    @if ($request->tasks->count() > 1)
        <section>
            <h2>Earlier assignments</h2>
            <div class="scroll"><table>
                <thead><tr><th>Assigned</th><th>Technician</th><th>Work done</th></tr></thead>
                <tbody>
                @foreach ($request->tasks->sortBy('id')->slice(0, -1) as $earlier)
                    <tr><td class="fixed">{{ $earlier->assigned_at->format('j M Y, H:i') }}</td><td>{{ $earlier->technician->full_name }}</td><td class="long">{{ $earlier->work_performed ?? 'Given to another technician' }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif

    <section>
        <h2>Log</h2>
        <div class="scroll"><table>
            <thead><tr><th>Time</th><th>Status</th><th>By</th><th>Note</th></tr></thead>
            <tbody>
            @foreach ($request->statusLogs as $log)
                <tr><td class="fixed">{{ $log->changed_at->format('j M Y, H:i') }}</td><td>{{ $log->new_status->label() }}</td><td>{{ $log->actor->full_name }}</td><td class="long">{{ $log->note }}</td></tr>
            @endforeach
            </tbody>
        </table></div>
    </section>
</x-layout>
