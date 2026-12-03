@props(['club', 'currentVersion'])

<x-app.card>
    <x-form :action="route('clubs.handbook.update', $club)" method="PUT" id="club-handbook-editor" data-handbook-editor data-link-prompt="{{ __('handbook.link_prompt') }}" data-editor-label="{{ __('handbook.content_label') }}">
        <x-form.hidden name="handbook_version" :value="old('handbook_version', $currentVersion)" />
        @error('handbook_version')
            <x-app.alert variant="danger">{{ $message }}</x-app.alert>
        @enderror
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('handbook.content_label') }}">
            <x-app.button type="button" variant="ghost" data-handbook-mode="visual">{{ __('handbook.visual_mode') }}</x-app.button>
            <x-app.button type="button" variant="ghost" data-handbook-mode="markdown">{{ __('handbook.markdown_mode') }}</x-app.button>
        </div>

        <div data-handbook-visual hidden>
            <div class="mb-3 flex flex-wrap gap-1" role="toolbar" aria-label="{{ __('handbook.content_label') }}">
                <x-app.button type="button" variant="ghost" data-handbook-command="heading-one" :aria-label="__('handbook.heading_one')">H1</x-app.button>
                <x-app.button type="button" variant="ghost" data-handbook-command="heading-two" :aria-label="__('handbook.heading_two')">H2</x-app.button>
                <x-app.button type="button" variant="ghost" data-handbook-command="bold" :aria-label="__('handbook.bold')">B</x-app.button>
                <x-app.button type="button" variant="ghost" data-handbook-command="italic" :aria-label="__('handbook.italic')">I</x-app.button>
                <x-app.button type="button" variant="ghost" data-handbook-command="bullet-list" :aria-label="__('handbook.bullet_list')">•</x-app.button>
                <x-app.button type="button" variant="ghost" data-handbook-command="ordered-list" :aria-label="__('handbook.ordered_list')">1.</x-app.button>
                <x-app.button type="button" variant="ghost" data-handbook-command="link" :aria-label="__('handbook.link')">@</x-app.button>
            </div>
            <div data-handbook-canvas class="handbook-content min-h-72 rounded-lg border border-zinc-300 px-4 py-3 focus-within:border-emerald-600 dark:border-zinc-700 [&_.ProseMirror]:min-h-64 [&_.ProseMirror]:outline-none"></div>
        </div>

        <div data-handbook-raw>
            <x-form.textarea name="handbook_markdown" :label="__('handbook.content_label')" :value="old('handbook_markdown', $club->handbook_markdown)" rows="18" class="font-mono" />
        </div>

    </x-form>
</x-app.card>
