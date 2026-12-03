@props(['html', 'headings'])

<div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_16rem]">
    @if ($headings)
        <x-handbook.mobile-contents :$headings />
        <x-app.card class="hidden lg:sticky lg:top-8 lg:col-start-2 lg:row-start-1 lg:block">
            <x-handbook.contents :$headings />
        </x-app.card>
    @endif

    <x-app.card class="min-w-0 lg:col-start-1 lg:row-start-1"><x-handbook.content :$html /></x-app.card>
</div>
