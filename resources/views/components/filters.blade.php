<form class="filters" method="get">
    {{ $slot }}
    <button type="submit">Find</button>
    @if (array_filter(request()->except('page')))<a class="clear" href="{{ url()->current() }}">Clear</a>@endif
</form>
