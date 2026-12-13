<x-slot:subtitle>
    {{ $this->activeProjectId === null ? 'Pilih project di sidebar' : 'Perintah yang diusulkan agen. Tidak ada yang dijalankan sebelum kamu setujui.' }}
</x-slot:subtitle>

<div>
<div class="od-stack" style="gap:18px"
     x-data="{
        confirm: null,
        ask(kind, el) { this.confirm = { kind, id: el.dataset.id, command: el.dataset.command, project: el.dataset.project } },
        run() { const c = this.confirm; this.confirm = null; c.kind === 'approve' ? $wire.approve(c.id) : $wire.deny(c.id) },
     }"
     x-on:keydown.escape.window="confirm = null">

    {{-- Confirms a decision with the exact command and target in view, in
         place of the browser's confirm(): running SQL cannot be undone. --}}
    <template x-if="confirm">
        <div class="overlay" x-on:click.self="confirm = null">
            <div class="card dialog od-stack" role="alertdialog" aria-modal="true"
                 aria-labelledby="decisionTitle" aria-describedby="decisionText" x-trap.noscroll="confirm">
                <h2 id="decisionTitle" class="dialog-title"
                    x-text="confirm.kind === 'approve' ? 'Jalankan perintah ini?' : 'Tolak usulan ini?'"></h2>
                <p id="decisionText" class="muted small" style="margin:0">
                    <span x-show="confirm.kind === 'approve'">Perintah langsung dijalankan di <strong x-text="confirm.project" style="color:var(--adbm-text)"></strong> dan tidak bisa dibatalkan.</span>
                    <span x-show="confirm.kind === 'deny'">Perintah tidak dijalankan. Agen diberi tahu bahwa kamu menolaknya.</span>
                </p>
                <pre class="code" x-text="confirm.command"></pre>
                <div class="od-row" style="gap:8px;justify-content:flex-end">
                    <button type="button" class="btn ghost" x-on:click="confirm = null">Batal</button>
                    <button type="button" class="btn" :class="confirm.kind === 'approve' ? 'primary' : 'danger'" x-on:click="run()"
                            x-text="confirm.kind === 'approve' ? 'Jalankan di ' + confirm.project : 'Tolak usulan'"></button>
                </div>
            </div>
        </div>
    </template>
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

                <div class="od-row" style="gap:8px;justify-content:flex-end"
                     data-id="{{ $action->id }}"
                     data-command="{{ $action->command }}"
                     data-project="{{ $action->project?->name ?? 'database target' }}">
                    @can('approve-actions')
                        <button type="button" class="btn danger" x-on:click="ask('deny', $el.parentElement)">
                            <svg class="od-icon"><use href="#i-x" /></svg>
                            Tolak
                        </button>

                        <button type="button" class="btn primary" x-on:click="ask('approve', $el.parentElement)">
                            <svg class="od-icon"><use href="#i-check" /></svg>
                            Setujui
                        </button>
                    @else
                        <span class="muted small">Menunggu persetujuan admin</span>
                    @endcan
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
</div>
