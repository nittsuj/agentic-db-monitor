<x-slot:subtitle>
    Kelola peran pengguna yang terdaftar di aplikasi
</x-slot:subtitle>

<div class="od-stack" style="gap:18px">
    <section class="card od-stack" style="gap:12px">
        <div class="section-head">
            <h2 class="card-title">Daftar pengguna</h2>
            <span class="badge">{{ $users->count() }} pengguna</span>
        </div>

        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Ubah peran</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    @php
                        $currentRole = $user->roles->first()?->name;
                        $isSelf = $user->id === auth()->id();
                    @endphp
                    <tr wire:key="user-{{ $user->id }}">
                        <td>{{ $user->name }}</td>
                        <td class="mono small">{{ $user->email }}</td>
                        <td>
                            <span class="badge {{ $currentRole === \App\Support\Rbac::ADMIN ? 'ok' : '' }}">
                                {{ $currentRole ?? '—' }}
                            </span>
                        </td>
                        <td>
                            <select
                                class="input"
                                aria-label="Peran untuk {{ $user->name }}"
                                wire:change="setRole({{ $user->id }}, $event.target.value)"
                                @disabled($isSelf)
                            >
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected($currentRole === $role)>{{ $role }}</option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</div>
