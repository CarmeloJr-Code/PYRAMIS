{{--
    Sideways bars, one row per item, biggest first as the caller orders them.
    Each row writes its figure beside the bar, so nothing has to be read off a
    scale. An optional second bar under each row compares against another
    figure, such as expected sales against what is in stock.
--}}
@props([
    'rows',
    'label',
    'valueLabel' => null,
    'compareLabel' => null,
])

@php
    /** @var list<array{label: string, value: int|float, display?: string, color?: string, compare?: int|float, compareDisplay?: string}> $rows */
    $peak = max(1, ...array_map(
        fn (array $row): float => max((float) $row['value'], (float) ($row['compare'] ?? 0)),
        $rows ?: [['value' => 1]],
    ));
    $compares = collect($rows)->contains(fn (array $row): bool => array_key_exists('compare', $row));

    // Written out in full so Tailwind finds every class it has to build.
    $colors = [
        'accent' => 'bg-accent',
        'green' => 'bg-green-500',
        'amber' => 'bg-amber-500',
        'red' => 'bg-red-500',
        'zinc' => 'bg-zinc-400',
    ];
@endphp

<figure {{ $attributes->class('w-full') }} role="img" aria-label="{{ $label }}">
    @if ($compares && ($valueLabel || $compareLabel))
        <figcaption class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-zinc-500" aria-hidden="true">
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-accent"></span>{{ $valueLabel }}</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-zinc-300 dark:bg-zinc-500"></span>{{ $compareLabel }}</span>
        </figcaption>
    @endif

    <ul class="space-y-3" aria-hidden="true">
        @foreach ($rows as $row)
            <li>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate">{{ $row['label'] }}</span>
                    <span class="shrink-0 font-medium tabular-nums">
                        {{ $row['display'] ?? number_format($row['value']) }}
                        @if (array_key_exists('compare', $row))
                            <span class="font-normal text-zinc-500">/ {{ $row['compareDisplay'] ?? number_format($row['compare']) }}</span>
                        @endif
                    </span>
                </div>

                <div class="mt-1 h-2.5 w-full rounded-full bg-zinc-100 dark:bg-zinc-700">
                    <div
                        class="h-2.5 rounded-full {{ $colors[$row['color'] ?? 'accent'] ?? 'bg-accent' }}"
                        style="width: {{ round($row['value'] / $peak * 100, 1) }}%"
                    ></div>
                </div>

                @if (array_key_exists('compare', $row))
                    <div class="mt-1 h-1.5 w-full rounded-full bg-zinc-100 dark:bg-zinc-700">
                        <div class="h-1.5 rounded-full bg-zinc-300 dark:bg-zinc-500" style="width: {{ round($row['compare'] / $peak * 100, 1) }}%"></div>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</figure>
