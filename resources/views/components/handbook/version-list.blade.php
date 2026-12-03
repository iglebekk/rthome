@props(['club', 'versions'])

@if ($versions->isEmpty())
    <x-app.empty-state :title="__('handbook.history.empty_title')" :description="__('handbook.history.empty_description')" icon="clock" />
@else
    <div class="grid gap-3">
        @foreach ($versions as $version)
            <x-app.card class="flex flex-wrap items-center justify-between gap-3">
                <div class="grid gap-1">
                    <x-app.heading>{{ __('handbook.history.version', ['number' => $version->version]) }}</x-app.heading>
                    <x-app.text size="sm">
                        @if ($version->is_imported)
                            {{ __('handbook.history.imported_on', ['date' => $version->created_at->translatedFormat('j. M Y H:i')]) }}
                        @else
                            {{ __('handbook.history.edited_by', ['name' => $version->editor?->name ?? __('handbook.history.unknown_editor'), 'date' => $version->created_at->translatedFormat('j. M Y H:i')]) }}
                        @endif
                    </x-app.text>
                </div>
                <x-app.link-button :href="route('clubs.handbook.versions.show', [$club, $version])" variant="ghost">{{ __('handbook.history.view') }}</x-app.link-button>
            </x-app.card>
        @endforeach
    </div>
    <x-app.pagination :paginator="$versions" />
@endif
