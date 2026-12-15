<x-slot:subtitle>
    Kesehatan database dalam {{ App\Livewire\Dashboard\HealthDashboard::RANGES[$this->minutes] }} terakhir
</x-slot:subtitle>

<x-slot:actions>
    <div class="segmented" role="group" aria-label="Rentang waktu">
        @foreach (App\Livewire\Dashboard\HealthDashboard::RANGES as $minutes => $label)
            <button type="button"
                aria-pressed="{{ $this->minutes === $minutes ? 'true' : 'false' }}"
                wire:click="setRange({{ $minutes }})">{{ $label }}</button>
        @endforeach
    </div>
</x-slot:actions>

{{-- One fixed root: Livewire tags the first element that starts a line, and the
     @if leaves a marker in front of the empty state's card, so the lazy-loaded
     component would tag an inner element and lose track of itself. --}}
<div>
    @if ($this->project === null)
        <div class="card">
            <x-empty icon="db" title="Belum ada project dipilih">
                Tambahkan profil database atau pilih project dari sidebar.
                <x-slot:action>
                    <flux:modal.trigger name="create-project-modal">
                        <button type="button" class="btn primary">
                            <svg class="od-icon"><use href="#i-plus" /></svg>
                            Tambah koneksi database
                        </button>
                    </flux:modal.trigger>
                </x-slot:action>
            </x-empty>
        </div>
    @else
        @php
            $trends = $this->trends;
            $breached = $trends->filter(fn (array $trend): bool => $trend['breached']);
            $rangeLabel = App\Livewire\Dashboard\HealthDashboard::RANGES[$this->minutes];

            // The two metrics every engine reports lead the stat row; others fill in when missing.
            $heroKeys = collect(['connection_pool_used', 'slow_queries_per_min'])->filter(fn (string $key): bool => $trends->has($key));
            $heroes = $heroKeys->map(fn (string $key): array => $trends[$key])
                ->concat($trends->except($heroKeys->all())->values())
                ->take(2);
            $heroLook = [
                ['icon' => 'plug', 'tone' => 'ok'],
                ['icon' => 'clock', 'tone' => 'warn'],
            ];

            $score = $this->healthScore;
            $scoreTone = fn (?float $pct): string => match (true) {
                $pct === null => '',
                $pct >= 90 => 'ok',
                $pct >= 70 => 'warn',
                default => 'breach',
            };
            $circumference = 2 * M_PI * 52;
        @endphp

        <div class="od-stack" style="gap:18px">
            {{-- Everything up to the trends fills exactly one screen, the chart taking the slack,
                 so the next section starts below the fold instead of peeking in. --}}
            <div class="dash-fold"
                 x-data="{ top: 0 }"
                 x-init="top = $el.getBoundingClientRect().top + window.scrollY"
                 :style="`min-height: calc(100dvh - ${top}px - 20px)`">
            <div class="od-cluster" style="gap:8px">
                <h2 class="card-title" style="margin-right:4px">{{ $this->project->name }}</h2>
                <span class="badge">{{ $this->project->driver->label() }}</span>
                <span class="badge {{ $this->source['replay'] ? 'info' : 'ok' }}">{{ $this->source['label'] }}</span>
                @if ($this->source['detail'])
                    <span class="badge">{{ $this->source['detail'] }}</span>
                @endif
            </div>

            {{-- Status first: the answer to "is it okay?" before any chart. --}}
            @if ($breached->isNotEmpty())
                <div class="alert">
                    <svg class="od-icon" style="color:var(--adbm-danger)"><use href="#i-alert" /></svg>
                    <div>
                        <strong>{{ $breached->count() }} metrik melewati threshold</strong>
                        <span class="muted small">{{ $breached->pluck('label')->implode(', ') }}</span>
                    </div>

                    @if ($this->breachQuestion !== null)
                        <a href="{{ route('chat', ['ask' => $this->breachQuestion]) }}"
                           class="btn sm primary"
                           style="margin-left:auto;flex:none">
                            <svg class="od-icon"><use href="#i-chat" /></svg>
                            Tanya agen
                        </a>
                    @endif
                </div>
            @elseif ($trends->isNotEmpty())
                @php
                    $guarded = $trends->filter(fn (array $trend): bool => $trend['within_pct'] !== null)->count();
                @endphp
                @if ($guarded > 0)
                    <div class="status-ok" role="status">
                        <span class="dot"></span>
                        <strong>Semua metrik normal</strong>
                        <span class="muted small">{{ $guarded }} metrik dalam batas threshold</span>
                    </div>
                @else
                    <div class="status-ok" role="status">
                        <span class="dot"></span>
                        <strong>Metrik terkumpul</strong>
                        <span class="muted small">
                            Belum ada threshold aktif untuk {{ $trends->count() }} metrik.
                            <a href="{{ route('thresholds') }}" style="color:var(--adbm-accent)">Atur threshold</a>
                        </span>
                    </div>
                @endif
            @endif

            <section class="stat-grid" aria-label="Ringkasan">
                <div class="card stat">
                    <div class="stat-head">
                        <span class="stat-icon info"><svg class="od-icon"><use href="#i-db" /></svg></span>
                        <span class="stat-label">Database terpantau</span>
                    </div>
                    <span class="metric">{{ $projectCount }}</span>
                    <div class="stat-meta">
                        <span class="badge info">{{ $activeProjectCount }} aktif</span>
                        <span class="muted small">
                            @if ($lastSampleAt)
                                Sampel terakhir {{ \Illuminate\Support\Carbon::parse($lastSampleAt)->diffForHumans() }}
                            @else
                                belum ada sampel
                            @endif
                        </span>
                    </div>
                </div>

                @foreach ($heroes as $i => $hero)
                    @php
                        $flat = abs($hero['delta']) < 0.05;
                        $rising = $hero['delta'] > 0;
                        $deltaTone = $flat ? 'flat' : (($rising === $hero['warns']) ? 'bad' : 'good');
                    @endphp

                    <div class="card stat {{ $hero['breached'] ? 'is-breach' : '' }}">
                        <div class="stat-head">
                            <span class="stat-icon {{ $heroLook[$i]['tone'] }}"><svg class="od-icon"><use href="#i-{{ $heroLook[$i]['icon'] }}" /></svg></span>
                            <span class="stat-label">{{ $hero['label'] }}</span>
                        </div>
                        <div class="od-row" style="align-items:baseline;gap:6px">
                            <span class="metric">{{ number_format($hero['latest'], 1) }}</span>
                            <span class="muted">{{ $hero['unit'] }}</span>
                        </div>
                        <div class="stat-meta">
                            <span class="badge {{ $hero['breached'] ? 'breach' : 'ok' }}">{{ $hero['breached'] ? 'Lewat batas' : 'Normal' }}</span>
                            <span class="stat-delta {{ $deltaTone }}">
                                @if ($flat)
                                    &mdash; Stabil
                                @else
                                    {{ $rising ? '↑ +' : '↓ ' }}{{ number_format($hero['delta'], 1) }}
                                @endif
                                <span class="muted">{{ $rangeLabel }}</span>
                            </span>
                        </div>
                        <div class="stat-spark" style="color:{{ $hero['breached'] ? 'var(--adbm-danger)' : 'var(--adbm-accent)' }}">
                            <x-dashboard.metric-chart :values="$hero['values']" />
                        </div>
                    </div>
                @endforeach

                <div class="card stat {{ $breached->isNotEmpty() ? 'is-breach' : '' }}">
                    <div class="stat-head">
                        <span class="stat-icon breach"><svg class="od-icon"><use href="#i-alert" /></svg></span>
                        <span class="stat-label">Alert aktif</span>
                    </div>
                    <span class="metric">{{ $breached->count() }}</span>
                    <div class="stat-meta">
                        <span class="badge {{ $breached->isNotEmpty() ? 'breach' : 'ok' }}">{{ $breached->isNotEmpty() ? 'Perlu tindakan' : 'Aman' }}</span>
                        <a class="small stat-link" href="{{ route('approvals') }}">{{ $this->pendingActions->count() }} menunggu persetujuan</a>
                    </div>
                </div>
            </section>

            <section class="dash-main">
                <div class="card trends" x-data="{ tab: @js($trends->keys()->first()) }">
                    <div class="trends-head">
                        <h2 class="card-title">Tren</h2>
                        <span class="muted small">{{ $rangeLabel }} terakhir</span>
                    </div>

                    @if ($trends->isEmpty())
                        <x-empty icon="gauge" title="Belum ada metrik">Kolektor mengambil sampel pertama dalam 5 menit.</x-empty>
                    @else
                        @php
                            $missing = collect(App\Enums\MetricKey::cases())
                                ->filter(fn (App\Enums\MetricKey $metric): bool => $metric->availableFor($this->project->driver) && ! $trends->has($metric->value))
                                ->map(fn (App\Enums\MetricKey $metric): string => $metric->displayName());
                        @endphp

                        <div class="tabs-bar">
                        <div class="tabs" role="tablist" aria-label="Metrik">
                            @foreach ($trends as $key => $trend)
                                <button type="button" role="tab" class="tab"
                                    :aria-selected="tab === @js($key)"
                                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                    @click="tab = @js($key)">
                                    {{ $trend['label'] }}
                                    @if ($trend['breached'])
                                        <span class="dot warn" aria-label="lewat batas"></span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        @if ($missing->isNotEmpty())
                            {{-- Compact so the trends card fits one screen; the full list is in the tooltip. --}}
                            <span class="trends-missing" tabindex="0" title="Belum ada data untuk {{ $missing->implode(', ') }}.">
                                <svg class="od-icon"><use href="#i-info" /></svg>
                                {{ $missing->count() }} metrik belum ada data
                            </span>
                        @endif
                        </div>

                        @foreach ($trends as $key => $trend)
                            <div role="tabpanel" class="trends-panel" x-show="tab === @js($key)" @unless ($loop->first) x-cloak @endunless>
                                <div class="trends-summary">
                                    <div class="od-row" style="align-items:baseline;gap:6px">
                                        <span class="metric sm">{{ number_format($trend['latest'], 1) }}</span>
                                        <span class="muted small">{{ $trend['unit'] }}</span>
                                        <span class="badge {{ $trend['breached'] ? 'breach' : 'ok' }}" style="margin-left:6px">{{ $trend['breached'] ? 'Lewat batas' : 'Normal' }}</span>
                                    </div>
                                    <dl class="trends-stats">
                                        <div><dt>min</dt><dd>{{ number_format($trend['min'], 1) }}</dd></div>
                                        <div><dt>rata-rata</dt><dd>{{ number_format($trend['mean'], 1) }}</dd></div>
                                        <div><dt>maks</dt><dd>{{ number_format($trend['max'], 1) }}</dd></div>
                                        <div><dt>sampel</dt><dd>{{ $trend['samples'] }}</dd></div>
                                    </dl>
                                </div>

                                <x-dashboard.trend-chart :id="$key" :values="$trend['values']" :times="$trend['times']"
                                    :limit="$trend['limit']" :breach-side="$trend['breach_side']" :minutes="$this->minutes"
                                    :unit="$trend['unit']" style="color:var(--adbm-accent)"
                                    wire:key="trend-{{ $key }}-{{ $this->minutes }}" />

                                <div class="chart-legend">
                                    <span><i class="swatch" style="background:var(--adbm-accent)"></i>{{ $trend['label'] }}</span>
                                    @if ($trend['limit'] !== null)
                                        <span><i class="swatch dashed"></i>Threshold</span>
                                        @if ($trend['breach_side'] !== null)
                                            <span><i class="swatch area"></i>{{ $trend['breach_side'] === 'above' ? 'Di atas batas' : 'Di bawah batas' }}</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        @endforeach

                    @endif
                </div>

                <div class="card health">
                    <h2 class="card-title">Kesehatan sistem</h2>

                    <div class="donut {{ $scoreTone($score) }}">
                        <svg viewBox="0 0 120 120" role="img" aria-label="Skor kesehatan {{ $score === null ? 'belum tersedia' : $score.'%' }}">
                            <circle cx="60" cy="60" r="52" class="donut-track" />
                            @if ($score !== null)
                                <circle cx="60" cy="60" r="52" class="donut-value"
                                    stroke-dasharray="{{ round($circumference * $score / 100, 2) }} {{ round($circumference, 2) }}" />
                            @endif
                        </svg>
                        <div class="donut-label">
                            <span class="metric">{{ $score === null ? '—' : $score.'%' }}</span>
                            <span class="muted small">{{ $score === null ? 'belum ada threshold' : 'dalam batas' }}</span>
                        </div>
                    </div>

                    @php
                        $scored = $trends->filter(fn (array $trend): bool => $trend['within_pct'] !== null);
                    @endphp

                    @if ($scored->isEmpty())
                        <p class="muted small" style="margin:0;text-align:center">
                            Skor dihitung dari threshold aktif.
                            <a href="{{ route('thresholds') }}" style="color:var(--adbm-accent)">Atur threshold</a>
                        </p>
                    @else
                        <ul class="health-list">
                            @foreach ($scored as $trend)
                                <li>
                                    <span>{{ $trend['label'] }}</span>
                                    <strong class="tone-{{ $scoreTone($trend['within_pct']) }}">{{ (int) $trend['within_pct'] }}%</strong>
                                </li>
                            @endforeach
                        </ul>
                        <p class="muted small" style="margin:0">Persentase waktu {{ $rangeLabel }} terakhir yang berada dalam threshold aktif.</p>
                    @endif
                </div>
            </section>
            </div>

            @if ($this->signals !== [])
                <section class="card od-stack" style="gap:12px">
                    <div class="section-head">
                        <h2 class="card-title">Sinyal terkuat saat anomali</h2>
                        <span class="badge info">{{ $this->source['label'] }}</span>
                    </div>

                    <table class="table">
                        <thead>
                            <tr>
                                <th>Metrik</th>
                                <th>Normal</th>
                                <th>Anomali</th>
                                <th>Deviasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->signals as $signal)
                                <tr>
                                    <td>{{ $signal['label'] }}</td>
                                    <td class="mono">{{ number_format($signal['baseline'], 1) }}</td>
                                    <td class="mono">{{ number_format($signal['window'], 1) }}</td>
                                    <td class="mono" style="color:{{ $signal['deviation'] > 0 ? 'var(--adbm-danger)' : 'var(--adbm-info)' }}">
                                        {{ $signal['deviation'] > 0 ? '+' : '' }}{{ number_format($signal['deviation'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            <section class="grid-2">
                <div class="card od-stack" style="gap:12px">
                    <h2 class="card-title">Persetujuan tertunda</h2>

                    @if ($this->pendingActions->isEmpty())
                        <x-empty icon="shield">Tidak ada usulan yang menunggu persetujuan.</x-empty>
                    @else
                        <table class="table">
                            <tbody>
                                @foreach ($this->pendingActions as $action)
                                    <tr>
                                        <td class="mono" style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $action->command }}</td>
                                        <td><span class="badge">{{ $action->category->value }}</span></td>
                                        <td class="muted small">{{ $action->proposed_at->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                <div class="card od-stack" style="gap:12px">
                    <div class="section-head">
                        <h2 class="card-title">Threshold</h2>
                        <a class="btn sm ghost" href="{{ route('thresholds') }}">
                            <svg class="od-icon"><use href="#i-edit" /></svg>
                            Ubah
                        </a>
                    </div>

                    @if ($this->thresholds->isEmpty())
                        <x-empty icon="gauge">Belum ada threshold untuk project ini.</x-empty>
                    @else
                        <table class="table">
                            <tbody>
                                @foreach ($this->thresholds as $threshold)
                                    <tr>
                                        <td>{{ App\Enums\MetricKey::tryFrom($threshold->key)?->displayName() ?? $threshold->key }}</td>
                                        <td style="font-variant-numeric:tabular-nums">{{ $threshold->operator->symbol() }} {{ number_format($threshold->value, 1) }}</td>
                                        <td>
                                            <span class="badge {{ $threshold->enabled ? 'ok' : '' }}">
                                                {{ $threshold->enabled ? 'Aktif' : 'Nonaktif' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </section>

            <section class="card od-stack" style="gap:12px">
                <h2 class="card-title">Aksi terakhir</h2>

                @if ($this->recentLogs->isEmpty())
                    <x-empty icon="check">Belum ada aksi yang tercatat.</x-empty>
                @else
                    <table class="table">
                        <tbody>
                            @foreach ($this->recentLogs as $log)
                                <tr>
                                    <td class="mono" style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $log->command }}</td>
                                    <td>
                                        <span class="badge {{ match ($log->decision->value) {
                                            'executed', 'approved' => 'ok',
                                            'denied' => '',
                                            'failed' => 'breach',
                                            default => '',
                                        } }}">{{ $log->decision->value }}</span>
                                    </td>
                                    <td class="muted small">{{ $log->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>
    @endif
</div>
