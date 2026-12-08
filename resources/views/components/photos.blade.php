@props(['attachments'])
@if ($attachments->isNotEmpty())
    <div class="photos">
        @foreach ($attachments as $photo)
            <a href="{{ route('requests.photo', $photo) }}" target="_blank" rel="noopener"><img src="{{ route('requests.photo', $photo) }}" alt="Fault photo {{ $loop->iteration }}" loading="lazy"></a>
        @endforeach
    </div>
@else
    <p class="text-muted">No photos attached.</p>
@endif
