<x-layouts.app :title="__('handbook.history.title')" :$club>
    <x-app.page-header :title="__('handbook.history.title')" :description="__('handbook.history.description')" :eyebrow="$club->name">
        <x-slot:actions>
            <x-app.link-button :href="route('clubs.handbook.show', $club)" variant="ghost">{{ __('app.actions.back') }}</x-app.link-button>
        </x-slot:actions>
    </x-app.page-header>

    <x-handbook.version-list :$club :$versions />
</x-layouts.app>
