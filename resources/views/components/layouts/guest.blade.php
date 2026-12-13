<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' | '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fluxAppearance
</head>
<body>
    <x-icons />

    {{-- Pages for signed-out visitors: the pine brand panel beside the form. --}}
    <div class="guest">
        <aside class="guest-brand">
            <div class="brand od-row">
                <span class="brand-mark"><svg class="od-icon"><use href="#i-db" /></svg></span>
                <span>Agentic DB Monitor</span>
            </div>

            <div class="guest-pitch">
                <span class="guest-chip"><span class="dot"></span> MySQL &amp; PostgreSQL</span>
                <p class="guest-line">Database kamu sehat?</p>
                <p class="guest-text">Pantau metrik, scan skema, dan tanya agen AI kenapa query melambat. Setiap perubahan menunggu persetujuanmu.</p>

                <ul class="guest-points">
                    <li><svg class="od-icon"><use href="#i-gauge" /></svg> Metrik live dengan threshold per project</li>
                    <li><svg class="od-icon"><use href="#i-chat" /></svg> Agen diagnostik yang hanya membaca</li>
                    <li><svg class="od-icon"><use href="#i-shield" /></svg> Setiap perintah tulis butuh persetujuanmu</li>
                </ul>
            </div>

            <svg class="guest-pulse" viewBox="0 0 400 60" preserveAspectRatio="none" aria-hidden="true">
                <polyline points="0,40 90,40 120,40 140,12 165,52 190,24 210,40 400,40" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
            </svg>
        </aside>

        <main class="guest-main">
            <section class="guest-form od-stack" style="gap:18px">
                {{ $slot }}
            </section>
        </main>
    </div>
</body>
</html>
