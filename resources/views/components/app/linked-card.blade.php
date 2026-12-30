@props(['href', 'title'])

<x-app.card class="flex items-center p-0 transition hover:border-emerald-300 dark:hover:border-emerald-700">
    <a href="{{ $href }}" {{ $attributes }} class="flex min-w-0 flex-1 items-start justify-between gap-4 p-4">
        <div class="grid min-w-0 gap-1">
            <x-app.heading>{{ $title }}</x-app.heading>
            {{ $slot }}
        </div>
        {{ $badge ?? '' }}
    </a>
    {{ $actions ?? '' }}
</x-app.card>
