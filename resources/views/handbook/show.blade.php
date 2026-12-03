<x-layouts.app :title="__('handbook.title')" :$club>
    <x-app.page-header :title="__('handbook.title')" :description="__('handbook.description')" :eyebrow="$club->name">
        <x-slot:actions>
            <x-app.link-button :href="route('clubs.handbook.versions.index', $club)" variant="ghost" icon="clock">{{ __('handbook.history.title') }}</x-app.link-button>
            <x-app.link-button :href="route('clubs.handbook.edit', $club)" icon="pencil-square">{{ __('handbook.edit') }}</x-app.link-button>
        </x-slot:actions>
    </x-app.page-header>

    @if ($html !== '')
        <x-handbook.reader :$html :$headings />
    @else
        <x-app.empty-state :title="__('handbook.empty_title')" :description="__('handbook.empty_description')" icon="book-open">
            <x-slot:action>
                <x-app.link-button :href="route('clubs.handbook.edit', $club)">{{ __('handbook.edit') }}</x-app.link-button>
            </x-slot:action>
        </x-app.empty-state>
    @endif
</x-layouts.app>
