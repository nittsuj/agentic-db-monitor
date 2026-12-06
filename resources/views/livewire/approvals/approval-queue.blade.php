<x-slot:subtitle>
    {{ $this->activeProjectId === null ? 'Pilih project di sidebar' : 'Perintah yang diusulkan agen. Tidak ada yang dijalankan sebelum kamu setujui.' }}
</x-slot:subtitle>

<div class="od-stack" style="gap:18px">
    <section class="od-stack" style="gap:12px">
        <div class="section-head">
            <h2 class="card-title">Menunggu persetujuan</h2>
            <span class="badge {{ count($actions) > 0 ? 'warn' : '' }}">{{ count($actions) }} usulan</span>
        </div>

        @forelse ($actions as $action)
            <div class="card od-stack" style="gap:12px">
                <div class="od-row" style="justify-content:space-between;gap:12px">
                    <div class="od-cluster" style="gap:8px">
                        <span class="badge info">{{ $action->category->value }}</span>
                        <span class="badge">{{ $action->engine->label() }}</span>
                        <span class="muted small">diajukan {{ $action->proposed_at->diffForHumans() }}</span>
                    </div>
                </div>

                <pre class="code">{{ $action->command }}</pre>

                <div class="od-row" style="gap:8px;justify-content:flex-end">
                    <button type="button" class="btn danger" wire:click="deny('{{ $action->id }}')"
                            wire:confirm="Tolak usulan ini? Perintah tidak akan dijalankan.">
                        <svg class="od-icon"><use href="#i-x" /></svg>
                        Tolak
                    </button>

                    <button type="button" class="btn primary" wire:click="approve('{{ $action->id }}')"
                            wire:confirm="Jalankan perintah ini di database target?">
                        <svg class="od-icon"><use href="#i-check" /></svg>
                        Setujui
                    </button>
                </div>
            </div>
        @empty
            <div class="card">
                <x-empty icon="shield">Tidak ada usulan yang menunggu. Usulan dari agen di chat akan muncul di sini.</x-empty>
            </div>
        @endforelse
    </section>

    <section class="card od-stack" style="gap:12px">
        <h2 class="card-title">Riwayat keputusan</h2>

        @if ($history->isEmpty())
            <x-empty icon="clock">Belum ada keputusan yang tercatat.</x-empty>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Perintah</th>
                        <th>Keputusan</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($history as $log)
                        <tr>
                            <td class="mono" style="max-width:360px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $log->command }}</td>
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
