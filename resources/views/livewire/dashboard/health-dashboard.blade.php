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
        $kpis = collect($this->kpis);
        $breached = $kpis->filter(fn (array $kpi): bool => $kpi['breached']);
        $withData = $kpis->filter(fn (array $kpi): bool => $kpi['value'] !== null);
        $withoutData = $kpis->filter(fn (array $kpi): bool => $kpi['value'] === null);
    @endphp

    <div class="od-stack" style="gap:18px">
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
        @elseif ($withData->isNotEmpty())
            <div class="status-ok" role="status">
                <span class="dot"></span>
                <strong>Semua metrik normal</strong>
                <span class="muted small">{{ $withData->count() }} metrik dalam batas threshold</span>
            </div>
        @endif

        @if ($lastSampleAt)
            <p class="muted small" style="margin:-8px 0 0">
                Sampel terakhir {{ \Illuminate\Support\Carbon::parse($lastSampleAt)->diffForHumans() }}
            </p>
        @endif

        <section class="grid-kpi">
            @forelse ($withData as $kpi)
                <div class="card kpi {{ $kpi['breached'] ? 'is-breach' : '' }} od-stack" style="gap:12px;padding:16px 18px">
                    <div class="od-row" style="justify-content:space-between;gap:8px">
                        <span class="label">{{ $kpi['label'] }}</span>
                        <span class="badge {{ $kpi['breached'] ? 'breach' : 'ok' }}">
                            {{ $kpi['breached'] ? 'Lewat batas' : 'Normal' }}
                        </span>
                    </div>

                    <div class="od-row" style="align-items:baseline;gap:6px">
                        <span class="metric">{{ number_format($kpi['value'], 1) }}</span>
                        <span class="muted">{{ $kpi['unit'] }}</span>
                    </div>

                    @if ($kpi['secondary'] !== null)
                        <span class="muted small">
                            {{ $kpi['secondary']['label'] }}
                            <strong style="color:var(--adbm-text);font-weight:600">{{ $kpi['secondary']['value'] === null ? 'n/a' : number_format($kpi['secondary']['value'], 1) }}</strong>
                        </span>
                    @endif

                    <div style="height:44px;color:{{ $kpi['breached'] ? 'var(--adbm-danger)' : 'var(--adbm-accent)' }}">
                        <x-dashboard.metric-chart :values="$kpi['values']" :limit="$kpi['limit']" />
                    </div>
                </div>
            @empty
                <div class="card" style="grid-column:1/-1">
                    <x-empty icon="gauge" title="Belum ada metrik">Kolektor mengambil sampel pertama dalam 5 menit.</x-empty>
                </div>
            @endforelse
        </section>

        @if ($withData->isNotEmpty() && $withoutData->isNotEmpty())
            <p class="muted small" style="margin:-6px 0 0">
                Belum ada data untuk {{ $withoutData->pluck('label')->implode(', ') }}.
            </p>
        @endif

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

        @if ($this->series->isNotEmpty())
            <section class="od-stack" style="gap:12px">
                <h2 class="card-title">Tren metrik</h2>

                <div class="grid-2">
                    @foreach ($this->series as $key => $entry)
                        @php
                            $metricKey = App\Enums\MetricKey::tryFrom((string) $key);
                            $limit = $this->thresholds->where('enabled', true)->where('key', $key)->min('value');
                            $isBreached = $this->thresholds->where('enabled', true)->where('key', $key)
                                ->contains(fn (App\Models\Threshold $threshold): bool => $threshold->isBreachedBy((float) $entry['latest']));
                        @endphp

                        <div class="card od-stack" style="gap:10px">
                            <div class="od-row" style="justify-content:space-between;gap:8px">
                                <span class="label">{{ $metricKey?->displayName() ?? $key }}</span>
                                <span class="badge {{ $isBreached ? 'breach' : 'ok' }}">{{ $isBreached ? 'Lewat batas' : 'Normal' }}</span>
                            </div>

                            <div class="od-row" style="align-items:baseline;gap:8px">
                                <span class="metric sm">{{ number_format($entry['latest'], 1) }}</span>
                                <span class="muted small">min {{ number_format($entry['min'], 1) }}, maks {{ number_format($entry['max'], 1) }}, dari {{ $entry['samples'] }} sampel</span>
                            </div>

                            <div style="height:120px;color:{{ $isBreached ? 'var(--adbm-danger)' : 'var(--adbm-accent)' }}">
                                <x-dashboard.metric-chart :values="$entry['values']" :limit="$limit" />
                            </div>
                        </div>
                    @endforeach
                </div>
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
