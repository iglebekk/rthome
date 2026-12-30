@props(['link', 'club', 'manageable' => false])

<x-app.card class="flex items-center transition hover:border-emerald-300 dark:hover:border-emerald-700">
    <a href="{{ $link->url }}" target="_blank" rel="noopener noreferrer" class="flex min-w-0 flex-1 items-start justify-between gap-4 p-5">
        <div class="grid min-w-0 gap-1">
            <x-app.heading>{{ $link->name }}</x-app.heading>
            <x-app.text size="sm" class="truncate">{{ $link->url }}</x-app.text>
        </div>
        @if ($link->is_pinned)<x-app.badge>{{ __('links.pinned') }}</x-app.badge>@endif
    </a>
    @if ($manageable)
        <x-app.dropdown class="mr-3">
            <x-slot:trigger>
                <x-app.button variant="ghost" square icon="ellipsis-horizontal"
                    :aria-label="__('links.actions.menu', ['name' => $link->name])" />
            </x-slot:trigger>
            <x-slot:menu>
                <x-app.menu>
                    <x-app.menu-item icon="pencil" :href="route('clubs.links.edit', [$club, $link])">
                        {{ __('links.actions.edit') }}
                    </x-app.menu-item>
                    <x-app.menu-item icon="trash" variant="danger" x-on:click="$flux.modal('delete-link-{{ $link->getKey() }}').show()">
                        {{ __('links.actions.delete') }}
                    </x-app.menu-item>
                </x-app.menu>
            </x-slot:menu>
        </x-app.dropdown>
        <x-app.dialog :name="'delete-link-'.$link->getKey()" :title="__('links.delete_title', ['name' => $link->name])"
            :description="__('links.delete_description')" :confirm-label="__('links.actions.delete')"
            :action="route('clubs.links.destroy', [$club, $link])" />
    @endif
</x-app.card>
