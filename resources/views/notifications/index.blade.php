<x-layout title="Notifications">
    @if ($notifications->contains(fn ($n) => $n->read_at === null))
        <x-slot:actions>
            <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button type="submit">Mark all as read</button></form>
        </x-slot>
    @endif
    @if ($notifications->isEmpty())
        <p class="none">You have no notifications.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Received</th><th>Message</th><th>About</th><th></th></tr></thead>
            <tbody>
            @foreach ($notifications as $notification)
                <tr @class(['past' => $notification->read_at])>
                    <td class="fixed">{{ $notification->created_at->format('j M Y, H:i') }}</td>
                    <td><form method="post" action="{{ route('notifications.open', $notification) }}">@csrf<button class="plain" type="submit">{{ $notification->message }}</button></form></td>
                    <td>{{ $notification->type->label() }}</td>
                    <td>@unless ($notification->read_at)<b>New</b>@endunless</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $notifications->links() }}
</x-layout>
