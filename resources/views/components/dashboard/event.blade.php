@props(['event', 'club'])

<x-app.linked-card :href="route('clubs.events.show', [$club, $event])" :title="$event->name">
    <x-app.text size="sm">{{ $event->starts_at->timezone(config('app.display_timezone'))->translatedFormat('M j, Y · H:i') }}</x-app.text>
    @if ($event->location)
        <x-app.text size="sm">{{ $event->location }}</x-app.text>
    @endif
</x-app.linked-card>
