@props(['headings'])

<nav class="handbook-contents grid gap-3" aria-label="{{ __('handbook.contents') }}">
    <x-app.heading size="sm">{{ __('handbook.contents') }}</x-app.heading>
    <ol class="grid gap-1">
        @foreach ($headings as $heading)
            <li data-level="{{ $heading['level'] }}">
                <a href="#{{ $heading['id'] }}" class="block rounded px-2 py-1 text-sm text-zinc-700 hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-emerald-600 dark:text-zinc-300 dark:hover:bg-emerald-950/40 dark:hover:text-emerald-200">{{ $heading['text'] }}</a>
            </li>
        @endforeach
    </ol>
</nav>
