<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- Live updates (Reverb): sleutel van deze installatie, niet ingebakken in de build --}}
        <meta name="tf-realtime-key" content="{{ config('reverb.apps.apps.0.key') }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Huisstijlkleur van de omgeving (alleen geldige hex-kleur, anders TicketFox-oranje) --}}
        @php($brand = tenant() && preg_match('/^#[0-9a-fA-F]{6}$/', (string) tenant('primary_color')) ? tenant('primary_color') : '#f26514')
        <style>:root { --brand: {{ $brand }}; }</style>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        @if (strtolower($brand) !== '#f26514')
            {{-- Favicon in de huisstijlkleur van de omgeving (bovenste balk iets lichter, zoals het TicketFox-logo) --}}
            @php($light = '#'.collect(str_split(substr($brand, 1), 2))->map(fn ($h) => str_pad(dechex((int) round(hexdec($h) + (255 - hexdec($h)) * 0.22)), 2, '0', STR_PAD_LEFT))->implode(''))
            <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,{{ rawurlencode('<svg viewBox="7 3 58 58" xmlns="http://www.w3.org/2000/svg"><g transform="translate(7 0) skewX(-12)"><rect x="6" y="6" width="52" height="16" rx="5" fill="'.$light.'"/><path d="M24 22 H40 V31 H51 Q56 31 56 36 V41 Q56 46 51 46 H40 V53 Q40 58 35 58 H29 Q24 58 24 53 Z" fill="'.$brand.'"/></g></svg>') }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @endif
        {{-- Beginscherm-icoon in de huisstijlkleur van de omgeving --}}
        <link rel="apple-touch-icon" href="{{ tenant() ? '/m/icoon-180.png?v='.substr(md5($brand), 0, 6) : '/apple-touch-icon.png' }}">

        @if (tenant() && \App\Support\Modules::enabled('mobile') && ! preg_match('#^(portaal|admin|auth)/#', $page['component'] ?? ''))
            {{-- Installeerbaar als app (PWA), op telefoon én tablet; de app opent de gekozen weergave (/start) --}}
            <link rel="manifest" href="/m/manifest.webmanifest">
        @endif
        @if (str_starts_with($page['component'] ?? '', 'mobiel/'))
            {{-- TicketFox Mobiel: volle schermhoogte, statusbalk in de huisstijl --}}
            <meta name="theme-color" content="#0b1f2e">
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-title" content="TicketFox">
            <meta name="apple-mobile-web-app-status-bar-style" content="black">
            {{-- maximum-scale: iOS zoomt niet meer in bij het aantikken van een veld (knijpen blijft werken) --}}
            <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
        @endif

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
