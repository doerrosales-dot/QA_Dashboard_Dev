@php
    $width = 640;
    $height = 220;
    $padLeft = 36;
    $padRight = 16;
    $padTop = 18;
    $padBottom = 36;
    $plotWidth = $width - $padLeft - $padRight;
    $plotHeight = $height - $padTop - $padBottom;
    $points = $trend['points'];
    $count = max(count($points), 1);
    $peak = max($trend['peak'], 1);
    $coords = [];

    foreach ($points as $index => $point) {
        $x = $padLeft + ($count === 1 ? $plotWidth / 2 : ($index / ($count - 1)) * $plotWidth);
        $y = $padTop + $plotHeight - (($point['count'] / $peak) * $plotHeight);
        $coords[] = ['x' => $x, 'y' => $y, 'point' => $point];
    }

    $line = collect($coords)
        ->map(fn (array $coord): string => number_format($coord['x'], 1, '.', '').','.number_format($coord['y'], 1, '.', ''))
        ->implode(' ');

    $area = $line === ''
        ? ''
        : $padLeft.','.($padTop + $plotHeight).' '.$line.' '.($padLeft + $plotWidth).','.($padTop + $plotHeight);
@endphp

<section class="border border-line bg-panel px-4 py-4 sm:px-5" aria-labelledby="bug-trend-heading">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 id="bug-trend-heading" class="font-serif text-2xl">{{ $trend['label'] }}</h2>
            <p class="mt-1 text-sm text-muted">
                @if ($trend['total'] === 0)
                    No bugs fall in this window yet.
                @else
                    {{ $trend['total'] }} {{ $trend['total'] === 1 ? 'bug' : 'bugs' }} in this window.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Trend period">
            @foreach (['day' => 'Day', 'week' => 'Week', 'quarter' => 'Quarter'] as $value => $label)
                <a
                    href="{{ route('cards.index', $filters->query(['period' => $value]), false) }}"
                    @if ($trend['period'] === $value) aria-current="page" @endif
                    class="px-2.5 py-1 text-sm {{ $trend['period'] === $value ? 'bg-ink text-paper' : 'border border-line text-ink' }}"
                >{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="mt-4 overflow-x-auto">
        <svg
            viewBox="0 0 {{ $width }} {{ $height }}"
            class="h-auto min-w-[20rem] w-full text-bug"
            role="img"
            aria-label="{{ $trend['label'] }}"
        >
            <title>{{ $trend['label'] }}</title>
            <line x1="{{ $padLeft }}" y1="{{ $padTop }}" x2="{{ $padLeft }}" y2="{{ $padTop + $plotHeight }}" stroke="currentColor" stroke-opacity="0.18" />
            <line x1="{{ $padLeft }}" y1="{{ $padTop + $plotHeight }}" x2="{{ $padLeft + $plotWidth }}" y2="{{ $padTop + $plotHeight }}" stroke="currentColor" stroke-opacity="0.18" />

            @for ($guide = 1; $guide <= 3; $guide++)
                @php($y = $padTop + ($plotHeight / 3) * $guide)
                <line x1="{{ $padLeft }}" y1="{{ $y }}" x2="{{ $padLeft + $plotWidth }}" y2="{{ $y }}" stroke="currentColor" stroke-opacity="0.08" />
            @endfor

            @if ($area !== '')
                <polygon points="{{ $area }}" fill="currentColor" fill-opacity="0.12" />
            @endif

            @if ($line !== '')
                <polyline
                    points="{{ $line }}"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            @endif

            @foreach ($coords as $coord)
                <circle
                    cx="{{ number_format($coord['x'], 1, '.', '') }}"
                    cy="{{ number_format($coord['y'], 1, '.', '') }}"
                    r="{{ $coord['point']['count'] > 0 ? 4 : 2.5 }}"
                    fill="{{ $coord['point']['count'] > 0 ? 'currentColor' : 'var(--color-panel)' }}"
                    stroke="currentColor"
                    stroke-width="1.5"
                >
                    <title>{{ $coord['point']['label'] }}: {{ $coord['point']['count'] }}</title>
                </circle>
                <text
                    x="{{ number_format($coord['x'], 1, '.', '') }}"
                    y="{{ $height - 10 }}"
                    text-anchor="middle"
                    class="fill-muted"
                    font-size="11"
                >{{ $coord['point']['label'] }}</text>
            @endforeach

            <text x="8" y="{{ $padTop + 4 }}" class="fill-muted" font-size="11">{{ $peak }}</text>
            <text x="8" y="{{ $padTop + $plotHeight }}" class="fill-muted" font-size="11">0</text>
        </svg>
    </div>
</section>
