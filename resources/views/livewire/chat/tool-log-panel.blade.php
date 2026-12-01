<section class="od-stack" style="gap:8px;min-height:0" aria-label="Log eksekusi tool">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
        <span class="label" style="display:flex;align-items:center;gap:6px">
            <svg class="od-icon" style="width:13px;height:13px"><use href="#i-tool" /></svg>
            Log tool
        </span>
        <span class="muted small" wire:loading wire:target="refreshLogs">memuat…</span>
    </div>

    <ul class="od-stack" style="gap:6px;list-style:none;margin:0;padding:0;overflow-y:auto;max-height:280px">
        @forelse ($this->logs as $log)
            @php($ok = $log->status === \App\Enums\ToolExecutionStatus::Success)
            <li wire:key="tool-log-{{ $log->id }}" class="od-stack"
                style="gap:3px;padding:8px 10px;border-radius:var(--adbm-radius-sm);border:1px solid var(--adbm-border, transparent)">
                <div style="display:flex;justify-content:space-between;gap:6px;font-size:12.5px">
                    <code style="font-weight:600">{{ $log->tool_name }}</code>
                    <span style="color:{{ $ok ? 'var(--adbm-accent)' : 'var(--adbm-danger, #c0392b)' }}">
                        {{ $ok ? 'sukses' : 'gagal' }}
                    </span>
                </div>
                <span class="muted small">
                    {{ $log->created_at?->format('H:i:s') }} · {{ $log->duration_ms ?? '–' }} ms · IP {{ $log->ip_address ?? '–' }}
                </span>
                @if (! empty($log->arguments))
                    <code class="muted small od-truncate">{{ json_encode($log->arguments, JSON_UNESCAPED_SLASHES) }}</code>
                @endif
                @if (! $ok && $log->error)
                    <span class="small" style="color:var(--adbm-danger, #c0392b)">{{ \Illuminate\Support\Str::limit($log->error, 160) }}</span>
                @elseif ($log->result)
                    <details>
                        <summary class="muted small" style="cursor:pointer">Output</summary>
                        <pre style="margin:4px 0 0;max-height:160px;overflow:auto;font-size:11.5px;white-space:pre-wrap">{{ \Illuminate\Support\Str::limit($log->result, 2000) }}</pre>
                    </details>
                @endif
            </li>
        @empty
            <li class="muted small" style="padding:4px 2px">Belum ada tool yang dijalankan di chat ini.</li>
        @endforelse
    </ul>
</section>
