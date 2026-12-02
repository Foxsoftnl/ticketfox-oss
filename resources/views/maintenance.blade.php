{{-- Onderhoudspagina tijdens een update (artisan down) of afgesloten onderhoud (MaintenanceLock). Op zichzelf staand: geen Vite/JS nodig, ververst vanzelf. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="refresh" content="30">
    <meta name="robots" content="noindex">
    <title>{{ __('Brief maintenance') }} · TicketFox</title>
    <style>
        :root { color-scheme: light dark; --bg: #f3f4f6; --card: #fff; --text: #111827; --muted: #6b7280; --accent: #f26b1d; }
        @media (prefers-color-scheme: dark) { :root { --bg: #0b1220; --card: #111a2e; --text: #e5e7eb; --muted: #94a3b8; } }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--bg); color: var(--text);
               font: 15px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .card { width: 100%; max-width: 460px; background: var(--card); border-radius: 12px; padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,.12); }
        .logo { display: flex; align-items: center; gap: 8px; font-weight: 700; margin-bottom: 24px; }
        .logo span { width: 22px; height: 22px; border-radius: 6px; background: var(--accent); display: inline-block; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p { margin: 0 0 12px; color: var(--muted); }
        .eta { margin: 20px 0; padding: 14px 16px; border-radius: 8px; background: color-mix(in srgb, var(--accent) 12%, transparent); color: var(--text); }
        .eta b { font-size: 18px; }
        .bar { height: 4px; border-radius: 2px; overflow: hidden; background: color-mix(in srgb, var(--muted) 25%, transparent); }
        .bar i { display: block; height: 100%; width: 35%; background: var(--accent); animation: slide 1.6s ease-in-out infinite; }
        @keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(300%); } }
        small { display: block; margin-top: 16px; color: var(--muted); font-size: 12px; }
    </style>
</head>
<body>
    <main class="card">
        <div class="logo"><span></span> TicketFox</div>
        <h1>{{ __('We are carrying out some maintenance') }}</h1>
        @if (($kind ?? 'update') === 'maintenance')
            <p>{{ __(':title. TicketFox is therefore temporarily unavailable and logging in is not possible for a moment. Your data is kept safe.', ['title' => $title ?: __('Maintenance is being carried out')]) }}</p>
            @if (! empty($description))
                <p>{{ $description }}</p>
            @endif
        @else
            <p>{{ __('TicketFox is being updated and is therefore temporarily unavailable. Your data is kept safe.') }}</p>
        @endif
        <div class="eta">
            @if ($until)
                {{ __('Expected back online:') }} <b>± {{ $until }}</b>
            @else
                {{ __('Expected back online:') }} <b>{{ __('within a few minutes') }}</b>
            @endif
        </div>
        <div class="bar"><i></i></div>
        <small>{{ __('This page refreshes automatically. Then you can continue where you left off.') }}</small>
    </main>
</body>
</html>
