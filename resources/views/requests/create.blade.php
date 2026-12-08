<x-layout title="Report a fault">
    @if ($equipment === [])
        <p>Your department has no registered equipment. Contact the maintenance officer.</p>
    @else
        <section>
            <form method="post" action="{{ route('requests.store') }}" enctype="multipart/form-data">
                @csrf
                <x-field label="Device" name="equipment_id" type="select" :options="$equipment" placeholder="Choose" required data-already-reported="{{ $alreadyReported->toJson() }}" />
                <p class="message note beside" id="already-reported" role="status" hidden>This device already has an open request: <strong></strong>. Send another one only for a different fault.</p>
                <x-field label="What is wrong" name="description" type="textarea" required rows="5" maxlength="5000" />
                <x-field label="Cannot be used" name="device_unusable" type="checkbox" hint="Marks the device out of service from now" />
                <x-photo-upload label="Photos" />
                <div class="buttons">
                    <button class="main" type="submit">Send request</button>
                    <a class="button" href="{{ route('requests.index') }}">Cancel</a>
                </div>
            </form>
        </section>
    @endif
</x-layout>
