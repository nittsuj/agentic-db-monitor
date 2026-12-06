<x-slot:subtitle>
    Cari tabel tanpa primary key dan foreign key tanpa index
</x-slot:subtitle>


<div class="od-stack" style="gap:18px">
    @php($run = $this->run)

    {{-- Present only while the scan is queued or running: when it finishes this
         element leaves the page, and with it the once-a-second request. --}}
    @if ($run !== null && ! $run->status->isFinished())
        <div wire:poll.1s data-scan-polling hidden></div>
    @endif

    <section class="card od-stack" style="gap:14px">
        <div class="section-head">
            <h2 class="card-title">{{ $this->project?->name ?? 'Scan skema' }}</h2>

            <button type="button" class="btn primary" wire:click="start" wire:loading.attr="disabled" wire:target="start"
                    @disabled($this->project === null || ($run !== null && ! $run->status->isFinished()))>
                <svg class="od-icon"><use href="#i-play" /></svg>
                {{ $run === null ? 'Mulai scan' : 'Scan ulang' }}
            </button>
        </div>

        @if ($this->project === null)
            <x-empty icon="db" title="Belum ada project dipilih">Pilih project dulu di sidebar untuk memindai skemanya.</x-empty>
        @elseif ($run === null)
            <x-empty icon="eye" title="Belum pernah di-scan">Scan berjalan di latar belakang. Kamu bisa pindah halaman dan dapat notifikasi saat selesai.</x-empty>
        @else
            @php($percent = $run->percent())
            <div class="od-stack" style="gap:8px">
                <div class="od-row" style="justify-content:space-between;gap:12px">
                    <span class="small">
                        @switch($run->status)
                            @case(\App\Enums\ScanStatus::Queued)
                                Menunggu worker antrean…
                                @break
                            @case(\App\Enums\ScanStatus::Running)
                                Memeriksa <span class="mono">{{ $run->current_table ?? '…' }}</span>
                                ({{ $run->processed }}/{{ $run->total }})
                                @break
                            @case(\App\Enums\ScanStatus::Done)
                                Selesai, {{ $run->total }} tabel diperiksa
                                @break
                            @case(\App\Enums\ScanStatus::Failed)
                                Gagal
                                @break
                        @endswitch
                    </span>
                    <span class="small" style="font-weight:600;font-variant-numeric:tabular-nums">{{ $percent }}%</span>
                </div>

                <div role="progressbar" aria-label="Progres scan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}"
                     class="progress {{ $run->status === \App\Enums\ScanStatus::Failed ? 'failed' : '' }}">
                    <span style="width:{{ $percent }}%"></span>
                </div>
            </div>

            @if ($run->status === \App\Enums\ScanStatus::Failed)
                <div class="alert" role="alert">
                    <svg class="od-icon" style="color:var(--adbm-danger)"><use href="#i-alert" /></svg>
                    <span>{{ $run->error }}</span>
                </div>
            @endif
        @endif
    </section>

    @if ($run !== null && $run->findings !== null && ($run->findings !== [] || $run->status === \App\Enums\ScanStatus::Done))
        <section class="card od-stack" style="gap:12px">
            <div class="section-head">
                <h2 class="card-title">Temuan</h2>
                <span class="badge {{ $run->findings === [] ? 'ok' : 'warn' }}">{{ count($run->findings) }} tabel bermasalah</span>
            </div>

            @if ($run->findings === [])
                <x-empty icon="check">Tidak ada masalah ditemukan.</x-empty>
            @else
                <ul class="od-stack" style="gap:8px;list-style:none;margin:0;padding:0">
                    @foreach ($run->findings as $finding)
                        <li class="od-stack" style="gap:2px" wire:key="finding-{{ $finding['table'] }}">
                            <span class="mono" style="font-weight:600">{{ $finding['table'] }}</span>
                            @foreach ($finding['issues'] as $issue)
                                <span class="muted small">{{ $issue }}</span>
                            @endforeach
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
