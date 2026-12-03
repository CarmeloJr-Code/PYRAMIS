{{--
    A day-by-day line with a scale, oldest first. An optional second series is
    drawn dashed after it, for what is expected rather than what happened.

    Every figure it shows is also in a table on the same screen, so the drawing
    carries a short summary for screen readers instead of reading out each day.
--}}
@props([
    'points',
    'projection' => [],
    'label',
    'valueLabel' => null,
    'projectionLabel' => null,
    'prefix' => '',
    'decimals' => 0,
])

@php
    /** @var list<array{label: string, value: int|float}> $points */
    /** @var list<array{label: string, value: int|float}> $projection */
    $all = array_merge($points, $projection);
    $count = count($all);
    $last = max($count - 1, 1);

    // A round top for the scale, so the gridline labels read as plain numbers.
    $highest = max(1, ...array_map(fn (array $point): float => (float) $point['value'], $all ?: [['value' => 1]]));
    $step = 10 ** floor(log10($highest));
    $peak = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $step)->first(fn ($candidate) => $candidate >= $highest);

    $x = fn (int $index): float => round($index / $last * 100, 2);
    $y = fn (int|float $value): float => round(100 - $value / $peak * 100, 2);

    $actual = collect($points)->map(fn (array $point, int $index): string => $x($index).','.$y($point['value']))->implode(' ');
    $area = $points === [] ? '' : '0,100 '.$actual.' '.$x(count($points) - 1).',100';

    // The dashed line starts where the real one stops, so the two join up.
    $ahead = $projection === [] ? '' : collect($points === [] ? [] : [[count($points) - 1, end($points)['value']]])
        ->merge(collect($projection)->map(fn (array $point, int $index): array => [count($points) + $index, $point['value']]))
        ->map(fn (array $pair): string => $x($pair[0]).','.$y($pair[1]))
        ->implode(' ');

    $format = fn (int|float $value): string => $prefix.number_format($value, $decimals);

    $ticks = [$all[0]['label'] ?? '', $all[intdiv($count, 2)]['label'] ?? '', $all[$count - 1]['label'] ?? ''];
@endphp

<figure {{ $attributes->class('w-full') }}>
    @if ($valueLabel || ($projection !== [] && $projectionLabel))
        <figcaption class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-zinc-500" aria-hidden="true">
            @if ($valueLabel)
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-0.5 w-4 rounded bg-accent"></span>{{ $valueLabel }}
                </span>
            @endif
            @if ($projection !== [] && $projectionLabel)
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-4 border-t-2 border-dashed border-amber-500"></span>{{ $projectionLabel }}
                </span>
            @endif
        </figcaption>
    @endif

    <div class="flex gap-2" role="img" aria-label="{{ $label }}">
        <div class="flex h-48 flex-col justify-between text-end text-[11px] leading-none text-zinc-500 tabular-nums" aria-hidden="true">
            <span>{{ $format($peak) }}</span>
            <span>{{ $format($peak / 2) }}</span>
            <span>{{ $format(0) }}</span>
        </div>

        <div class="relative h-48 flex-1">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
                @foreach ([0, 50, 100] as $line)
                    <line x1="0" x2="100" y1="{{ $line }}" y2="{{ $line }}" class="stroke-zinc-200 dark:stroke-zinc-700" stroke-width="1" vector-effect="non-scaling-stroke" />
                @endforeach

                @if ($points !== [] && $projection !== [])
                    <line x1="{{ $x(count($points) - 1) }}" x2="{{ $x(count($points) - 1) }}" y1="0" y2="100" class="stroke-zinc-300 dark:stroke-zinc-600" stroke-width="1" stroke-dasharray="3 3" vector-effect="non-scaling-stroke" />
                @endif

                @if ($area !== '')
                    <polygon points="{{ $area }}" class="fill-accent/10" />
                    <polyline points="{{ $actual }}" fill="none" class="stroke-accent" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                @endif

                @if ($ahead !== '')
                    <polyline points="{{ $ahead }}" fill="none" class="stroke-amber-500" stroke-width="2" stroke-dasharray="6 4" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                @endif
            </svg>
        </div>
    </div>

    <div class="mt-2 flex justify-between ps-10 text-[11px] text-zinc-500" aria-hidden="true">
        @foreach ($ticks as $tick)
            <span>{{ $tick }}</span>
        @endforeach
    </div>
</figure>
