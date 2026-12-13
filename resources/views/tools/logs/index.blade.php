<x-layouts.app>
    <x-slot:title>Log alat</x-slot:title>
    <x-slot:heading>Log alat</x-slot:heading>
    <x-slot:subtitle>Semua alat yang dijalankan agen untukmu</x-slot:subtitle>

    <x-slot:actions>
        <a class="btn sm ghost" href="{{ route('chat.history') }}">Riwayat chat</a>
    </x-slot:actions>

    @php($filtering = $filters['q'] !== '' || $filters['status'] || $filters['agent'])

    <section class="card od-stack" style="gap:12px">
        <form method="GET" action="{{ route('tools.logs') }}" class="od-row" style="gap:8px;flex-wrap:wrap">
            <input class="input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama alat atau argumen…" maxlength="100" aria-label="Cari log alat" style="flex:1;min-width:200px">
            <select class="input" name="status" aria-label="Filter status" style="width:auto">
                <option value="">Semua status</option>
                @foreach (\App\Enums\ToolExecutionStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($filters['status'] === $case->value)>{{ $case->value }}</option>
                @endforeach
            </select>
            <select class="input" name="agent" aria-label="Filter agen" style="width:auto">
                <option value="">Semua agen</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent }}" @selected($filters['agent'] === $agent)>{{ \Illuminate\Support\Str::headline($agent) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn sm primary">Cari</button>
            @if ($filtering)
                <a class="btn sm ghost" href="{{ route('tools.logs') }}">Reset</a>
            @endif
        </form>

        @if ($logs->isEmpty())
            <x-empty icon="chat">{{ $filtering ? 'Tidak ada log yang cocok.' : 'Belum ada log alat.' }}</x-empty>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Alat</th>
                        <th>Agen</th>
                        <th>Status</th>
                        <th>Durasi</th>
                        <th>Percakapan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td class="muted small" title="{{ $log->created_at }}">{{ $log->created_at->diffForHumans() }}</td>
                            <td>
                                <code class="mono">{{ $log->tool_name }}</code>
                                <details>
                                    <summary class="small">Argumen &amp; hasil</summary>
                                    <pre class="mono small" style="white-space:pre-wrap;max-width:520px">{{ json_encode($log->arguments, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                                    <pre class="mono small" style="white-space:pre-wrap;max-width:520px">{{ \Illuminate\Support\Str::limit($log->error ?? $log->result ?? '', 500) }}</pre>
                                </details>
                            </td>
                            <td>{{ $log->loggable?->name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $log->status->value === 'success' ? 'ok' : 'breach' }}">{{ $log->status->value }}</span>
                            </td>
                            <td style="font-variant-numeric:tabular-nums">{{ $log->duration_ms !== null ? $log->duration_ms.' ms' : '—' }}</td>
                            <td>
                                @if ($log->chatMessage)
                                    <a href="{{ route('chat.history.show', $log->chatMessage->chat_session_id) }}">Buka</a>
                                @else
                                    <span class="muted small">API</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $logs->links('partials.pagination') }}
        @endif
    </section>
</x-layouts.app>
