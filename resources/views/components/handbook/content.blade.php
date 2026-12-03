@props(['html'])

<div {{ $attributes->class('handbook-content max-w-3xl px-1 py-2') }}>
    {!! $html !!}
</div>
