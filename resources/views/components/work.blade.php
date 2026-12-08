{{-- One work list on the start page. It is left out when there is nothing to do. --}}
@props(['title', 'work', 'all' => null])
@if ($work['total'])
    <section>
        <h2>{{ $title }} <span class="count">{{ $work['total'] }}</span></h2>
        <div class="scroll"><table class="linked work">{{ $slot }}</table></div>
        @if ($work['total'] > count($work['rows']))<p class="pager"><span>First {{ count($work['rows']) }} of {{ $work['total'] }}</span>@if ($all)<a class="button" href="{{ $all }}">Show all</a>@endif</p>@endif
    </section>
@endif
