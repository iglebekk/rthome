<x-layouts.app :title="__('handbook.edit_title')" :$club>
    <x-app.page-header :title="__('handbook.edit_title')" :description="__('handbook.edit_description')" :eyebrow="$club->name" />
    <x-form.actions class="sticky top-0 z-20 border-t-0 bg-stone-50 pb-4 shadow-[0_8px_10px_-8px_rgba(0,0,0,0.25)] dark:bg-zinc-950 dark:shadow-[0_8px_10px_-8px_rgba(0,0,0,0.6)]" data-test="handbook-actions">
        <x-app.link-button :href="route('clubs.handbook.show', $club)" variant="ghost">{{ __('app.actions.cancel') }}</x-app.link-button>
        <x-app.button type="submit" form="club-handbook-editor" data-test="handbook-save">{{ __('app.actions.save') }}</x-app.button>
    </x-form.actions>
    <x-handbook.editor :$club :$currentVersion />
</x-layouts.app>
