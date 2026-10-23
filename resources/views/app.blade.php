@php
    // Metadata and JSON-LD for whatever page is being rendered. Assembled in
    // PHP rather than in the Vue layout because SSR is off: this head is the
    // only copy a crawler ever reads.
    $seo = \App\Support\PageSeo::forRequest(request());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="msvalidate.01" content="BF7C65287DB127B7ED6FBEECA614C39C" />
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

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/logo.png" type="image/png">
        <link rel="apple-touch-icon" href="/logo.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title data-inertia>{{ $seo['title'] }}</title>
            <meta data-inertia head-key="description" name="description" content="{{ $seo['description'] }}">
            @if ($seo['robots'])
                <meta data-inertia head-key="robots" name="robots" content="{{ $seo['robots'] }}">
            @endif
            <link data-inertia head-key="canonical" rel="canonical" href="{{ $seo['canonical'] }}">
            <meta data-inertia head-key="og:type" property="og:type" content="{{ $seo['type'] }}">
            <meta data-inertia head-key="og:site_name" property="og:site_name" content="{{ config('seo.defaults.site_name') }}">
            <meta data-inertia head-key="og:title" property="og:title" content="{{ $seo['title'] }}">
            <meta data-inertia head-key="og:description" property="og:description" content="{{ $seo['description'] }}">
            <meta data-inertia head-key="og:url" property="og:url" content="{{ $seo['canonical'] }}">
            <meta data-inertia head-key="og:image" property="og:image" content="{{ $seo['image'] }}">
            <meta data-inertia head-key="twitter:card" name="twitter:card" content="summary_large_image">
            <meta data-inertia head-key="twitter:title" name="twitter:title" content="{{ $seo['title'] }}">
            <meta data-inertia head-key="twitter:description" name="twitter:description" content="{{ $seo['description'] }}">
            <meta data-inertia head-key="twitter:image" name="twitter:image" content="{{ $seo['image'] }}">
        </x-inertia::head>

        @foreach ($seo['schemas'] as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endforeach

        @php($gaId = config('analytics.ga_measurement_id'))
        @if ($gaId)
            <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
            <script>
                window.dataLayer = window.dataLayer || [];
                function gtag(){dataLayer.push(arguments);}
                gtag('js', new Date());
                gtag('config', '{{ $gaId }}');
            </script>
        @endif

        @php($apolloAppId = config('analytics.apollo_app_id'))
        @if ($apolloAppId)
            <script>
                function initApollo(){var n=Math.random().toString(36).substring(7),o=document.createElement("script");
                o.src="https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache="+n,o.async=!0,o.defer=!0,
                o.onload=function(){window.trackingFunctions.onLoad({appId:@js($apolloAppId)})},
                document.head.appendChild(o)}initApollo();
            </script>
        @endif
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
