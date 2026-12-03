<x-layouts.app :title="__('handbook.history.version', ['number' => $version->version])" :$club>
    <x-app.page-header :title="__('handbook.history.version', ['number' => $version->version])" :description="$versionDescription" :eyebrow="$club->name">
        <x-slot:actions>
            @unless ($isCurrentVersion)
                <x-form :action="route('clubs.handbook.versions.restore', [$club, $version])">
                    <x-form.hidden name="handbook_version" :value="old('handbook_version', $currentVersion)" />
                    @error('handbook_version')
                        <x-app.alert variant="danger">{{ $message }}</x-app.alert>
                    @enderror
                    <x-app.button type="submit">{{ __('handbook.history.restore') }}</x-app.button>
                </x-form>
            @endunless
            <x-app.link-button :href="route('clubs.handbook.versions.index', $club)" variant="ghost">{{ __('app.actions.back') }}</x-app.link-button>
        </x-slot:actions>
    </x-app.page-header>

    @if ($html !== '')
        <x-handbook.reader :$html :$headings />
    @else
        <x-app.empty-state :title="__('handbook.history.empty_version')" :description="__('handbook.history.empty_version_description')" icon="book-open" />
    @endif
</x-layouts.app>
