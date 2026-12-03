{{--
    Upright bars side by side, one per label, with each figure written above
    its bar. The tallest bar is drawn darker so the peak stands out.
--}}
@props([
    'rows',
    'label',
])

@php
    /** @var list<array{label: string, value: int|float, display?: string, hint?: string}> $rows */
    $peak = max(1, ...array_map(fn (array $row): float => (float) $row['value'], $rows ?: [['value' => 1]]));
    $highest = collect($rows)->max('value');
@endphp

<figure {{ $attributes->class('w-full') }} role="img" aria-label="{{ $label }}">
    <div class="flex h-48 items-end gap-2 border-b border-zinc-200 dark:border-zinc-700" aria-hidden="true">
        @foreach ($rows as $row)
            <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $row['hint'] ?? '' }}">
                <span class="text-xs font-medium tabular-nums">{{ $row['display'] ?? number_format($row['value']) }}</span>
                <div
                    @class([
                        'w-full max-w-12 rounded-t-md',
                        'bg-accent' => $row['value'] > 0 && $row['value'] == $highest,
                        'bg-orchid-300 dark:bg-orchid-700' => ! ($row['value'] > 0 && $row['value'] == $highest),
                    ])
                    style="height: {{ round($row['value'] / $peak * 85, 1) }}%"
                ></div>
            </div>
        @endforeach
    </div>

    <div class="mt-2 flex gap-2 text-center text-xs text-zinc-500" aria-hidden="true">
        @foreach ($rows as $row)
            <span class="flex-1 truncate">{{ $row['label'] }}</span>
        @endforeach
    </div>
</figure>
