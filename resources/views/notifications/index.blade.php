<x-layout intro="Messages about your requests, repairs and checks. Open one to go to it." title="Notifications">
    @if ($notifications->contains(fn ($n) => $n->read_at === null))
        <x-slot:actions>
            <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button type="submit">Mark all as read</button></form>
        </x-slot>
    @endif
    <section class="list">
    @if ($notifications->isEmpty())
        <p class="none">You have no notifications.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Message</th><th></th><th>Received</th></tr></thead>
            <tbody>
            @foreach ($notifications as $notification)
                <tr @class(['past' => $notification->read_at])>
                    <td><form method="post" action="{{ route('notifications.open', $notification) }}">@csrf<button class="plain notice" type="submit">{{ $notification->message }}</button></form><br><small class="quiet">{{ $notification->type->label() }}</small></td>
                    <td>@unless ($notification->read_at)<x-status label="New" :mark="1" tone="blue" />@endunless</td>
                    <td class="fixed">{{ $notification->created_at->format('j M Y, H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $notifications->links() }}
    </section>
</x-layout>
