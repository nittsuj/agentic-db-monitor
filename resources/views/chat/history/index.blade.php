<x-layouts.app>
    <x-slot:title>Riwayat chat</x-slot:title>
    <x-slot:heading>Riwayat chat</x-slot:heading>
    <x-slot:subtitle>Percakapanmu dan alat yang dipakai agen</x-slot:subtitle>

    <x-slot:actions>
        <a class="btn sm ghost" href="{{ route('chat') }}">Kembali ke chat</a>
    </x-slot:actions>

    <section class="card od-stack" style="gap:12px">
        @if ($sessions->isEmpty())
            <x-empty icon="chat">Belum ada percakapan.</x-empty>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Pesan</th>
                        <th>Terakhir</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sessions as $session)
                        <tr>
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
        @endif
    </section>
</x-layouts.app>
