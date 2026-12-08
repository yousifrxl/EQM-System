<x-layout title="Report a Fault">
    @if ($equipment === [])
        <div class="panel"><p>Your department has no registered equipment. Contact the maintenance officer.</p></div>
    @else
        <form class="panel" method="post" action="{{ route('requests.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-lg-6">
                    <x-field label="Equipment" name="equipment_id" type="select" :options="$equipment" placeholder="Select the faulty device" required data-already-reported="{{ $alreadyReported->toJson() }}" />
                    <p class="notice notice-warn" id="already-reported" role="status" hidden>This device already has an open request: <strong></strong>. Submit another one only for a different fault.</p>
                    <x-field label="Fault description" name="description" type="textarea" required rows="5" maxlength="5000" placeholder="What happens, and when did it start? For example: the machine powers on but no image appears on the screen." />
                    <div class="form-check field">
                        <input class="form-check-input" type="checkbox" id="device_unusable" name="device_unusable" value="1" @checked(old('device_unusable'))>
                        <label class="form-check-label" for="device_unusable">The device cannot be used
                            <span class="form-text d-block">Tick this to mark it out of service and start counting downtime now.</span></label>
                    </div>
                    <div class="row">
                        <x-field class="col-sm-6" label="Department" name="department_name" :value="auth()->user()->department?->name" disabled />
                        <x-field class="col-sm-6" label="Reported by" name="reporter_name" :value="auth()->user()->full_name" disabled />
                    </div>
                </div>
                <div class="col-lg-6"><x-photo-upload label="Fault photos (optional)" /></div>
            </div>
            <div class="form-buttons">
                <button class="btn btn-primary" type="submit">Submit request</button>
                <a class="btn btn-quiet" href="{{ route('requests.index') }}">Cancel</a>
            </div>
            <p class="form-text mb-0 mt-3">You get a request number, and the maintenance officer is notified.</p>
        </form>
    @endif
</x-layout>
