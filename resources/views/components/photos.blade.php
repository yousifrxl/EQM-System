@props(['attachments'])
@if ($attachments->isNotEmpty())
    <div class="photos">
        @foreach ($attachments as $photo)
            <a href="{{ route('requests.photo', $photo) }}" target="_blank" rel="noopener"><img src="{{ route('requests.photo', $photo) }}" alt="Fault photo {{ $loop->iteration }}"></a>
        @endforeach
    </div>
@endif
