<x-layouts.app>
    <x-slot:title>Riwayat chat</x-slot:title>
    <x-slot:heading>Riwayat chat</x-slot:heading>
    <x-slot:subtitle>Percakapanmu dan alat yang dipakai agen</x-slot:subtitle>

    <x-slot:actions>
        <a class="btn sm ghost" href="{{ route('tools.logs') }}">Log alat</a>
        <a class="btn sm ghost" href="{{ route('chat') }}">Kembali ke chat</a>
    </x-slot:actions>

    @php($filtering = $q !== '' || $projectId)

    <section class="card od-stack" style="gap:12px">
        <form method="GET" action="{{ route('chat.history') }}" class="od-row" style="gap:8px;flex-wrap:wrap">
            <input class="input" type="search" name="q" value="{{ $q }}" placeholder="Cari judul, project, atau isi pesan…" maxlength="100" aria-label="Cari percakapan" style="flex:1;min-width:200px">
            <select class="input" name="project" aria-label="Filter project" style="width:auto">
                <option value="">Semua project</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected($projectId === $project->id)>{{ $project->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn sm primary">Cari</button>
            @if ($filtering)
                <a class="btn sm ghost" href="{{ route('chat.history') }}">Reset</a>
            @endif
        </form>

        @if ($sessions->isEmpty())
            <x-empty icon="chat">{{ $filtering ? 'Tidak ada percakapan yang cocok.' : 'Belum ada percakapan.' }}</x-empty>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Project</th>
                        <th>Pesan</th>
                        <th>Terakhir</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sessions as $session)
                        <tr>
                            <td>{{ $session->title ?? 'Tanpa judul' }}</td>
                            <td>{{ $session->project->name }}</td>
                            <td style="font-variant-numeric:tabular-nums">{{ $session->messages_count }}</td>
                            <td class="muted small">
                                {{ $session->messages_max_created_at
                                    ? \Illuminate\Support\Carbon::parse($session->messages_max_created_at)->diffForHumans()
                                    : 'belum ada' }}
                            </td>
                            <td style="text-align:right"><a href="{{ route('chat.history.show', $session) }}">Buka</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{ $sessions->links('partials.pagination') }}
        @endif
    </section>
</x-layouts.app>
