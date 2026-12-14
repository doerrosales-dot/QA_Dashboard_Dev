@php
    $width = 640;
    $height = 148;
    $padLeft = 30;
    $padRight = 40;
    $padTop = 18;
    $padBottom = 28;
    $plotWidth = $width - $padLeft - $padRight;
    $plotHeight = $height - $padTop - $padBottom;
    $points = $trend['points'];
    $count = max(count($points), 1);
    $peak = max($trend['peak'], 1);
    $bugCoords = [];
    $rateCoords = [];

    foreach ($points as $index => $point) {
        $x = $padLeft + ($count === 1 ? $plotWidth / 2 : ($index / ($count - 1)) * $plotWidth);
        $bugY = $padTop + $plotHeight - (($point['count'] / $peak) * $plotHeight);
        $rate = $point['completion_rate'];
        $rateY = $rate === null
            ? $padTop + $plotHeight
            : $padTop + $plotHeight - (($rate / 100) * $plotHeight);

        $bugCoords[] = ['x' => $x, 'y' => $bugY, 'point' => $point];
        $rateCoords[] = ['x' => $x, 'y' => $rateY, 'point' => $point, 'has_rate' => $rate !== null];
    }

    $bugLine = collect($bugCoords)
        ->map(fn (array $coord): string => number_format($coord['x'], 1, '.', '').','.number_format($coord['y'], 1, '.', ''))
        ->implode(' ');

    $rateLine = collect($rateCoords)
        ->filter(fn (array $coord): bool => $coord['has_rate'])
        ->map(fn (array $coord): string => number_format($coord['x'], 1, '.', '').','.number_format($coord['y'], 1, '.', ''))
        ->implode(' ');

    $area = $bugLine === ''
        ? ''
        : $padLeft.','.($padTop + $plotHeight).' '.$bugLine.' '.($padLeft + $plotWidth).','.($padTop + $plotHeight);
@endphp

<section class="border border-line bg-panel px-3 py-3 sm:px-4" aria-labelledby="bug-trend-heading">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 id="bug-trend-heading" class="font-serif text-lg sm:text-xl">{{ $trend['label'] }}</h2>
            <p class="mt-0.5 text-xs text-muted">
                @if ($trend['total'] === 0 && $trend['fixes'] === 0)
                    No bugs or bugfixes fall in this window yet.
                @else
                    <span class="text-bug">{{ $trend['total'] }} {{ $trend['total'] === 1 ? 'bug' : 'bugs' }}</span>
                    ·
                    <span class="text-fix">{{ $trend['fixes'] }} {{ $trend['fixes'] === 1 ? 'bugfix' : 'bugfixes' }}</span>
                    @if ($trend['completion_rate'] !== null)
                        ·
                        <span class="text-ink">{{ $trend['completion_rate'] }}% completion</span>
                    @endif
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Trend period">
            @foreach (['day' => 'Day', 'week' => 'Week', 'quarter' => 'Quarter'] as $value => $label)
                <a
                    href="{{ route('cards.index', $filters->query(['period' => $value]), false) }}"
                    @if ($trend['period'] === $value) aria-current="page" @endif
                    class="px-2 py-0.5 text-xs {{ $trend['period'] === $value ? 'bg-ink text-paper' : 'border border-line text-ink' }}"
                >{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="mt-2 flex flex-wrap gap-3 text-[11px] text-muted" aria-hidden="true">
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-block h-1.5 w-3 rounded-sm bg-bug"></span>
            Bugs reported
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="inline-block h-0.5 w-3 bg-fix"></span>
            Completion rate
        </span>
    </div>

    <div class="mt-2 w-full overflow-x-auto">
        <svg
            viewBox="0 0 {{ $width }} {{ $height }}"
            preserveAspectRatio="none"
            class="h-40 w-full"
            role="img"
            aria-label="{{ $trend['label'] }} with completion rate"
        >
            <title>{{ $trend['label'] }} — {{ $trend['total'] }} bugs, {{ $trend['completion_rate'] ?? 0 }}% completion</title>
            <line x1="{{ $padLeft }}" y1="{{ $padTop }}" x2="{{ $padLeft }}" y2="{{ $padTop + $plotHeight }}" class="stroke-bug" stroke-opacity="0.22" />
            <line x1="{{ $padLeft + $plotWidth }}" y1="{{ $padTop }}" x2="{{ $padLeft + $plotWidth }}" y2="{{ $padTop + $plotHeight }}" class="stroke-fix" stroke-opacity="0.28" />
            <line x1="{{ $padLeft }}" y1="{{ $padTop + $plotHeight }}" x2="{{ $padLeft + $plotWidth }}" y2="{{ $padTop + $plotHeight }}" class="stroke-bug" stroke-opacity="0.18" />

            @for ($guide = 1; $guide <= 3; $guide++)
                @php($y = $padTop + ($plotHeight / 3) * $guide)
                <line x1="{{ $padLeft }}" y1="{{ $y }}" x2="{{ $padLeft + $plotWidth }}" y2="{{ $y }}" class="stroke-bug" stroke-opacity="0.08" />
            @endfor

            @if ($area !== '')
                <polygon points="{{ $area }}" class="fill-bug" fill-opacity="0.12" />
            @endif

            @if ($bugLine !== '')
                <polyline
                    points="{{ $bugLine }}"
                    fill="none"
                    class="stroke-bug"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            @endif

            @if ($rateLine !== '')
                <polyline
                    points="{{ $rateLine }}"
                    fill="none"
                    class="stroke-fix"
                    stroke-width="1.5"
                    stroke-dasharray="4 3"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            @endif

            @foreach ($bugCoords as $coord)
                <circle
                    cx="{{ number_format($coord['x'], 1, '.', '') }}"
                    cy="{{ number_format($coord['y'], 1, '.', '') }}"
                    r="{{ $coord['point']['count'] > 0 ? 3 : 2 }}"
                    class="{{ $coord['point']['count'] > 0 ? 'fill-bug' : 'fill-panel' }} stroke-bug"
                    stroke-width="1.25"
                >
                    <title>{{ $coord['point']['label'] }}: {{ $coord['point']['count'] }} bugs · {{ $coord['point']['completion_rate'] === null ? 'n/a' : $coord['point']['completion_rate'].'%' }} completion</title>
                </circle>
                @if ($coord['point']['count'] > 0)
                    <text
                        x="{{ number_format($coord['x'], 1, '.', '') }}"
                        y="{{ number_format(max($padTop + 8, $coord['y'] - 7), 1, '.', '') }}"
                        text-anchor="middle"
                        class="fill-bug"
                        font-size="9"
                        font-weight="600"
                    >{{ $coord['point']['count'] }}</text>
                @endif
                <text
                    x="{{ number_format($coord['x'], 1, '.', '') }}"
                    y="{{ $height - 8 }}"
                    text-anchor="middle"
                    class="fill-muted"
                    font-size="9"
                >{{ $coord['point']['label'] }}</text>
            @endforeach

            @foreach ($rateCoords as $coord)
                @if ($coord['has_rate'])
                    <circle
                        cx="{{ number_format($coord['x'], 1, '.', '') }}"
                        cy="{{ number_format($coord['y'], 1, '.', '') }}"
                        r="2.25"
                        class="fill-fix stroke-fix"
                        stroke-width="1"
                    />
                @endif
            @endforeach

            <text x="6" y="{{ $padTop + 3 }}" class="fill-bug" font-size="9">{{ $peak }}</text>
            <text x="6" y="{{ $padTop + $plotHeight }}" class="fill-muted" font-size="9">0</text>
            <text x="{{ $padLeft + $plotWidth + 6 }}" y="{{ $padTop + 3 }}" class="fill-fix" font-size="9">100%</text>
            <text x="{{ $padLeft + $plotWidth + 6 }}" y="{{ $padTop + $plotHeight }}" class="fill-muted" font-size="9">0%</text>
        </svg>
    </div>
</section>
