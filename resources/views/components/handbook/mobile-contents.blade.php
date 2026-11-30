@props(['headings'])

<div class="lg:hidden">
    <x-app.dropdown position="bottom" align="start">
        <x-slot:trigger>
            <x-app.button type="button" variant="ghost" icon="chevron-down" class="w-full justify-between border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900" data-test="handbook-mobile-contents-trigger">
                {{ __('handbook.contents') }}
            </x-app.button>
        </x-slot:trigger>
        <x-slot:menu>
            <x-app.menu class="max-h-72 overflow-y-auto" data-test="handbook-mobile-contents-menu">
                @foreach ($headings as $heading)
                    <x-app.menu-item :href="'#'.$heading['id']">{{ $heading['text'] }}</x-app.menu-item>
                @endforeach
            </x-app.menu>
        </x-slot:menu>
    </x-app.dropdown>
</div>
