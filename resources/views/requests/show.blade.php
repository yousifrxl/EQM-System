<x-layout :title="$request->request_no" :subtitle="$request->equipment->title().' · '.$request->equipment->department->name">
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
