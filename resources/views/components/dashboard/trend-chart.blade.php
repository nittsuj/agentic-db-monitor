<div {{ $attributes->class('trend-chart') }} role="img" aria-label="Grafik tren metrik">
    <div class="trend-y" aria-hidden="true">
        @foreach ($yTicks() as $tick)
            <span style="top:{{ $tick['top'] }}%">{{ $tick['label'] }}</span>
        @endforeach
    </div>

    {{-- Hover (or focus + arrow keys) picks the nearest sample and shows its card. --}}
    <div class="trend-plot" tabindex="0"
         aria-label="Detail sampel: arahkan kursor, atau pakai panah kiri dan kanan"
         x-data="{
            points: @js($points()),
            i: null,
            get p() { return this.i === null ? null : this.points[this.i] },
            pick(event) {
                const box = $el.getBoundingClientRect();
                const pct = (event.clientX - box.left) / box.width * 100;
                let best = 0;
                this.points.forEach((point, k) => {
                    if (Math.abs(point.left - pct) < Math.abs(this.points[best].left - pct)) best = k;
                });
                this.i = best;
            },
            step(by) {
                this.i = Math.max(0, Math.min(this.points.length - 1, (this.i ?? this.points.length - 1) + by));
            },
         }"
         @mousemove="pick($event)"
         @mouseleave="i = null"
         @focus="i = points.length - 1"
         @blur="i = null"
         @keydown.left.prevent="step(-1)"
         @keydown.right.prevent="step(1)">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" preserveAspectRatio="none">
            <defs>
                {{-- One horizontal gradient colours both line and area point by point. --}}
                <linearGradient id="trend-tone-{{ $id }}" gradientUnits="userSpaceOnUse" x1="0" x2="{{ $width }}" y1="0" y2="0">
                    @foreach ($stops() as $stop)
                        <stop offset="{{ $stop['offset'] }}%" class="{{ $stop['bad'] ? 'stop-bad' : 'stop-ok' }}" />
                    @endforeach
                </linearGradient>
            </defs>

            @foreach ($yTicks() as $tick)
                <line class="trend-grid" x1="0" x2="{{ $width }}" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" vector-effect="non-scaling-stroke" />
            @endforeach

            @if ($limit !== null)
                <line class="trend-limit" x1="0" x2="{{ $width }}" y1="{{ $y($limit) }}" y2="{{ $y($limit) }}" vector-effect="non-scaling-stroke" />
            @endif

            @if ($values->isNotEmpty())
                @if ($areaPath() !== '')
                    <path d="{{ $areaPath() }}" fill="url(#trend-tone-{{ $id }})" fill-opacity="0.4" stroke="none" />
                @endif
                <path d="{{ $linePath() }}" class="trend-line" stroke="url(#trend-tone-{{ $id }})" vector-effect="non-scaling-stroke" />
            @endif
        </svg>

        <div class="trend-hover" x-show="p" x-cloak>
            <span class="trend-guide" :style="`left:${p?.left}%`"></span>
            <span class="trend-marker" :class="{ bad: p?.bad }" :style="`left:${p?.left}%;top:${p?.top}%`"></span>
            <div class="trend-tip" aria-live="polite"
                 :class="{ start: p?.left < 15, end: p?.left > 85, below: p?.top < 35 }"
                 :style="`left:${p?.left}%;top:${p?.top}%`">
                <span class="trend-tip-time" x-text="p?.time"></span>
                <strong class="trend-tip-value" :class="{ bad: p?.bad }" x-text="p?.value"></strong>
                <span class="badge" :class="p?.bad ? 'breach' : 'ok'" x-show="p?.status" x-text="p?.status"></span>
                @if ($limit !== null)
                    <span class="trend-tip-limit">batas {{ \App\View\Components\Dashboard\TrendChart::format($limit) }}{{ $unit !== '' ? ' '.$unit : '' }}</span>
                @endif
            </div>
        </div>

        @if ($limit !== null)
            <span class="trend-limit-label" style="top:{{ $top($limit) }}%">batas {{ \App\View\Components\Dashboard\TrendChart::format($limit) }}</span>
        @endif
    </div>

    <div class="trend-x" aria-hidden="true">
        @foreach ($xLabels() as $label)
            <span style="left:{{ $label['left'] }}%">{{ $label['label'] }}</span>
        @endforeach
    </div>
</div>
