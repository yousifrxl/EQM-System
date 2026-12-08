<x-layout title="Notifications">
    @if ($notifications->contains(fn ($n) => $n->read_at === null))
        <x-slot:actions>
            <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-quiet" type="submit">Mark all as read</button></form>
        </x-slot>
    @endif
    <ul class="notifications">
        @forelse ($notifications as $notification)
            <li @class(['unread' => ! $notification->read_at])>
                <form method="post" action="{{ route('notifications.open', $notification) }}">
                    @csrf
                    <button type="submit">
                        <span>{{ $notification->message }}</span>
                        <small>{{ $notification->type->label() }} · {{ $notification->created_at->format('j M Y H:i') }}@unless ($notification->read_at) · <strong>Unread</strong>@endunless</small>
                    </button>
                </form>
            </li>
        @empty
            <li class="empty">You have no notifications.</li>
        @endforelse
    </ul>
    {{ $notifications->links() }}
</x-layout>
