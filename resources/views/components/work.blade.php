{{-- One work list on the start page. It is left out when there is nothing to do. --}}
@props(['title', 'work', 'all' => null, 'hint' => null])
@if ($work['total'])
    <section id="{{ Str::slug($title) }}">
        <h2>{{ $title }} <span class="count">{{ $work['total'] }}</span>@if ($all)<a href="{{ $all }}">Show all</a>@endif</h2>
        @if ($hint)<p class="hint">{{ $hint }}</p>@endif
        <div class="scroll"><table class="linked work">{{ $slot }}</table></div>
        @isset($after){{ $after }}@endisset
        @if ($work['total'] > count($work['rows']))<p class="pager"><span>First {{ count($work['rows']) }} of {{ $work['total'] }}</span></p>@endif
    </section>
@endif
