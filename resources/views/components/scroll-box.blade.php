{{--
    Keeps a long table to a fixed height and scrolls inside it, with the
    header row pinned at the top, so a long list does not stretch the page.
    Reachable by keyboard so the inner scroll works without a mouse.
--}}
@props([
    'label' => null,
])

<div
    tabindex="0"
    role="region"
    @if ($label) aria-label="{{ $label }}" @endif
    {{ $attributes->class([
        'max-h-[28rem] overflow-auto rounded-lg border border-zinc-200 px-3 dark:border-zinc-700',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent',
        '[&_thead]:sticky [&_thead]:top-0 [&_thead]:z-10 [&_thead]:bg-white dark:[&_thead]:bg-zinc-800',
    ]) }}
>
    {{ $slot }}
</div>
