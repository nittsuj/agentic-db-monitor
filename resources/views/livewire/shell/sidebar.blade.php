<aside class="side" id="side" aria-label="Navigasi utama">
    <a class="brand od-row" href="{{ route('dashboard') }}">
        <span class="brand-mark"><svg class="od-icon"><use href="#i-db" /></svg></span>
        <span>Agentic DB Monitor</span>
    </a>

    <div class="side-section">
        <label class="label" for="proj">Project aktif</label>

        <select id="proj" class="input" wire:model.live="projectId">
            <option value="">Pilih project</option>
            @foreach ($projects as $project)
                <option value="{{ $project->id }}">{{ $project->name }}</option>
            @endforeach
        </select>

        <div class="od-row" style="gap:14px">
            @can('manage-projects')
                <flux:modal.trigger name="create-project-modal">
                    <button type="button" class="side-link">
                        <svg class="od-icon"><use href="#i-plus" /></svg>
                        Tambah
                    </button>
                </flux:modal.trigger>
            @endcan

            <flux:modal.trigger name="project-manager">
                <button type="button" class="side-link">
                    <svg class="od-icon"><use href="#i-edit" /></svg>
                    Kelola
                </button>
            </flux:modal.trigger>
        </div>
    </div>

    <nav aria-label="Halaman">
        <ul class="nav">
            <li>
                <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg class="od-icon"><use href="#i-grid" /></svg>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="{{ route('chat') }}" @if(request()->routeIs('chat', 'chat.history*')) aria-current="page" @endif>
                    <svg class="od-icon"><use href="#i-chat" /></svg>
                    Chat diagnostik
                </a>
            </li>
            <li>
                <a href="{{ route('approvals') }}" @if(request()->routeIs('approvals')) aria-current="page" @endif>
                    <svg class="od-icon"><use href="#i-shield" /></svg>
                    Persetujuan
                    @if ($pendingCount > 0)
                        <span class="count">{{ $pendingCount }}</span>
                    @endif
                </a>
            </li>
            <li>
                <a href="{{ route('thresholds') }}" @if(request()->routeIs('thresholds')) aria-current="page" @endif>
                    <svg class="od-icon"><use href="#i-gauge" /></svg>
                    Threshold
                </a>
            </li>
            <li>
                <a href="{{ route('scan') }}" @if(request()->routeIs('scan')) aria-current="page" @endif>
                    <svg class="od-icon"><use href="#i-eye" /></svg>
                    Scan skema
                </a>
            </li>
            @can('manage-ai-settings')
                <li>
                    <a href="{{ route('settings.ai') }}" @if(request()->routeIs('settings.ai')) aria-current="page" @endif>
                        <svg class="od-icon"><use href="#i-gear" /></svg>
                        Pengaturan AI
                    </a>
                </li>
            @endcan
            @role('admin')
                <li>
                    <a href="{{ url('/panel') }}">
                        <svg class="od-icon"><use href="#i-spark" /></svg>
                        Ringkasan
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users')) aria-current="page" @endif>
                        <svg class="od-icon"><use href="#i-shield" /></svg>
                        Pengguna
                    </a>
                </li>
            @endrole
        </ul>
    </nav>

    <div class="side-foot">
        @can('manage-ai-settings')
            <a class="provider" href="{{ route('settings.ai') }}"
               title="{{ $provider['base_url'] }}">
                <span class="dot {{ $hasKey ? '' : 'warn' }}"></span>
                <span class="od-stack" style="gap:1px;min-width:0">
                    <span class="mono small od-truncate">{{ $provider['model'] }}</span>
                    <span class="muted small">{{ $hasKey ? 'Agen siap' : 'API key belum diisi' }}</span>
                </span>
            </a>
        @else
            <span class="provider" title="{{ $provider['base_url'] }}">
                <span class="dot {{ $hasKey ? '' : 'warn' }}"></span>
                <span class="od-stack" style="gap:1px;min-width:0">
                    <span class="mono small od-truncate">{{ $provider['model'] }}</span>
                    <span class="muted small">{{ $hasKey ? 'Agen siap' : 'API key belum diisi' }}</span>
                </span>
            </span>
        @endcan


        @auth
            <div class="od-row" style="gap:10px" aria-label="Masuk sebagai {{ auth()->user()->name }}">
                <span class="od-stack" style="gap:1px;min-width:0;flex:1 1 auto">
                    <span class="small od-truncate" style="font-weight:500">{{ auth()->user()->name }}</span>
                    <span class="muted small od-truncate">{{ auth()->user()->email }}</span>
                </span>

                {{-- A plain form, not wire:click: logging out ends the session that
                     Livewire's own requests depend on. --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="side-link" style="margin:0">Keluar</button>
                </form>
            </div>
        @endauth

        <div class="od-row" style="gap:14px">
            <button type="button" class="side-link" data-theme-toggle>
                <svg class="od-icon"><use href="#i-moon" /></svg>
                Tema
            </button>

            @can('reset-demo-data')
                <button type="button" class="side-link" wire:click="resetDemoData"
                        wire:confirm="Pulihkan data demo? Data yang kamu buat sendiri tidak akan dihapus.">
                    <svg class="od-icon"><use href="#i-broom" /></svg>
                    Data demo
                </button>
            @endcan
        </div>
    </div>
</aside>
