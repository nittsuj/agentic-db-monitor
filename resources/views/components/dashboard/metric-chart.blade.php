@php($gradientId = 'mc-'.\Illuminate\Support\Str::random(8))
<div {{ $attributes->class('metric-chart') }}>
    <svg class="h-full w-full" viewBox="0 0 {{ $width }} {{ $height }}"
         preserveAspectRatio="none" role="img" aria-label="Grafik metrik">
        <defs>
            <linearGradient id="{{ $gradientId }}" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0%" stop-color="currentColor" stop-opacity="0.22" />
                <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
            </linearGradient>
        </defs>

        @if ($area() !== '')
            <polygon points="{{ $area() }}" fill="url(#{{ $gradientId }})" stroke="none" />
        @endif

        @if ($limit !== null)
            <line x1="0" x2="{{ $width }}" y1="{{ $y($limit) }}" y2="{{ $y($limit) }}"
                  stroke="var(--adbm-danger)" stroke-width="1" stroke-dasharray="4 4"
                  opacity="0.75" vector-effect="non-scaling-stroke" />
        @endif

        @if ($values->isNotEmpty())
            <polyline points="{{ $points() }}" fill="none" stroke="currentColor"
                      stroke-width="2" stroke-linejoin="round" stroke-linecap="round"
                      vector-effect="non-scaling-stroke" />
        @endif
    </svg>

    {{-- The newest sample as an HTML dot: inside the stretched SVG a circle would turn into an oval. --}}
    @if ($last() !== null)
        <span class="metric-chart-dot" aria-hidden="true"
              style="left:{{ round($last()[0] / $width * 100, 2) }}%;top:{{ round($last()[1] / $height * 100, 2) }}%"></span>
    @endif
</div>
