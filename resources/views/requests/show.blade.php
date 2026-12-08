<x-layout :title="$request->request_no" :subtitle="$request->equipment->title().' · '.$request->equipment->department->name">
    <x-slot:actions>
        @if (auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
            @switch ($request->status)
                @case (App\Enums\RequestStatus::Submitted)
                    <form method="post" action="{{ route('review.start', $request) }}">@csrf<button class="btn btn-primary" type="submit">Start review</button></form>
                    @break
                @case (App\Enums\RequestStatus::UnderReview)
                    <a class="btn btn-primary" href="{{ route('review.edit', $request) }}">Continue review</a>
                    @break
                @case (App\Enums\RequestStatus::Assigned)
                @case (App\Enums\RequestStatus::InProgress)
                    <a class="btn btn-quiet" href="{{ route('review.edit', $request) }}">Reassign</a>
                    @break
                @case (App\Enums\RequestStatus::Complete)
                    <a class="btn btn-quiet" href="{{ route('review.edit', $request) }}">Send back for repair</a>
                    @break
            @endswitch
        @endif
        @can('close', $request)
            <form method="post" action="{{ route('requests.close', $request) }}" data-confirm="Confirm that the device works and close {{ $request->request_no }}?">
                @csrf @method('patch')
                <button class="btn btn-primary" type="submit">Confirm and close request</button>
            </form>
        @endcan
    </x-slot>

    <section class="panel">
        <x-progress-steps :status="$request->status" />
        @if ($request->wasRejected())
            <p class="notice notice-neutral">This request was closed without a repair. Reason: {{ $request->latestLog?->note }}</p>
        @elseif ($request->isWaitingForInfo())
            <p class="notice notice-warn">The maintenance officer needs more information: <strong>{{ $request->latestLog->note }}</strong></p>
        @endif
        <div class="row">
            <div class="col-lg-6">
                <dl class="facts">
                    <dt>Equipment</dt><dd>{{ $request->equipment->title() }} ({{ $request->equipment->asset_code }})</dd>
                    <dt>Reported by</dt><dd>{{ $request->reporter->full_name }}, {{ $request->reported_at->format('j M Y H:i') }}</dd>
                    <dt>Priority</dt><dd><x-badge :of="$request->priority" /></dd>
                    <dt>Technician</dt><dd>{{ $request->currentTask?->technician->full_name ?? 'Not assigned yet' }}</dd>
                    @if ($request->currentTask?->target_completion_date)
                        <dt>Target date</dt><dd>{{ $request->currentTask->target_completion_date->format('j M Y') }}</dd>
                    @endif
                    <dt>Last update</dt><dd>{{ $request->latestLog?->changed_at->format('j M Y H:i') }}</dd>
                </dl>
            </div>
            <div class="col-lg-6">
                <h3 class="mt-0">Fault description</h3>
                <p class="prose">{{ $request->description }}</p>
                <x-photos :attachments="$request->attachments" />
            </div>
        </div>
        @if ($request->currentTask?->work_performed)
            <h3>Work performed</h3>
            <p class="prose">{{ $request->currentTask->work_performed }}</p>
            @if ($request->currentTask->test_result)<p class="prose"><span class="text-muted">Test result:</span> {{ $request->currentTask->test_result }}</p>@endif
        @endif
    </section>

    @can('respond', $request)
        <form class="panel" method="post" action="{{ route('requests.respond', $request) }}" enctype="multipart/form-data">
            @csrf
            <h2>Send the missing information</h2>
            <div class="row">
                <div class="col-lg-6"><x-field label="Your answer" name="answer" type="textarea" rows="5" maxlength="500" required /></div>
                <div class="col-lg-6"><x-photo-upload label="More photos (optional)" /></div>
            </div>
            <button class="btn btn-primary" type="submit">Send answer</button>
        </form>
    @endcan

    @if ($request->tasks->count() > 1)
        <section class="panel">
            <h2>Earlier assignments</h2>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Assigned</th><th>Technician</th><th>Result</th></tr></thead>
                <tbody>
                @foreach ($request->tasks->sortBy('id')->slice(0, -1) as $task)
                    <tr><td class="code">{{ $task->assigned_at->format('j M Y H:i') }}</td><td>{{ $task->technician->full_name }}</td><td>{{ $task->work_performed ?? 'Given to another technician' }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif

    <section class="panel">
        <h2>Status log</h2>
        <ol class="timeline">
            @foreach ($request->statusLogs as $log)
                <li>
                    <span class="code">{{ $log->changed_at->format('j M Y H:i') }}</span>
                    <div><strong>{{ $log->new_status->label() }}</strong> <span class="text-muted">by {{ $log->actor->full_name }}</span>
                        @if ($log->note)<div class="prose">{{ $log->note }}</div>@endif</div>
                </li>
            @endforeach
        </ol>
    </section>
</x-layout>
