@php
    $seoDefaults = config('seo.defaults');
    $seoOrg = config('seo.organization', []);
    $seoRouteName = optional(request()->route())->getName();
    $seoPage = config("seo.pages.{$seoRouteName}", []);
    // Metadata a controller shared for one record rather than for the route --
    // a blog article, say, whose title cannot live in config/seo.php. SSR is
    // off, so this is the only copy a crawler ever sees.
    $seoOverrides = request()->attributes->get('seoOverrides', []);
    $seoTitle = $seoOverrides['title'] ?? $seoPage['title'] ?? $seoDefaults['title'];
    $seoDescription = $seoOverrides['description'] ?? $seoPage['description'] ?? $seoDefaults['description'];
    $seoImagePath = $seoOverrides['image'] ?? $seoPage['image'] ?? $seoDefaults['image'];
    $seoType = $seoOverrides['type'] ?? 'website';
    $seoSiteUrl = rtrim($seoDefaults['site_url'], '/');
    $seoCanonical = $seoOverrides['canonical'] ?? $seoPage['canonical'] ?? ($seoSiteUrl . '/' . ltrim(request()->path(), '/'));
    $seoCanonical = rtrim($seoCanonical, '/') ?: $seoSiteUrl;
    $seoImage = str_starts_with($seoImagePath, 'http')
        ? $seoImagePath
        : $seoSiteUrl . '/' . ltrim($seoImagePath, '/');

    $seoSchemas = [];

    $organizationSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        '@id' => $seoSiteUrl . '/#organization',
        'name' => $seoDefaults['site_name'],
        'legalName' => $seoOrg['legal_name'] ?? $seoDefaults['site_name'],
        'url' => $seoSiteUrl,
        'logo' => $seoSiteUrl . '/' . ltrim($seoDefaults['image'], '/'),
        'email' => $seoOrg['email'] ?? null,
        'telephone' => $seoOrg['telephone'] ?? null,
        'areaServed' => $seoOrg['area_served'] ?? null,
        'address' => isset($seoOrg['address']) ? [
            '@type' => 'PostalAddress',
            'streetAddress' => $seoOrg['address']['street'] ?? null,
            'addressLocality' => $seoOrg['address']['locality'] ?? null,
            'addressRegion' => $seoOrg['address']['region'] ?? null,
            'postalCode' => $seoOrg['address']['postal_code'] ?? null,
            'addressCountry' => $seoOrg['address']['country'] ?? null,
        ] : null,
        'sameAs' => ! empty($seoOrg['same_as'] ?? []) ? array_values($seoOrg['same_as']) : null,
    ];
    $seoSchemas[] = array_filter($organizationSchema, fn ($v) => $v !== null && $v !== []);

    $seoSchemas[] = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@id' => $seoSiteUrl . '/#website',
        'url' => $seoSiteUrl,
        'name' => $seoDefaults['site_name'],
        'publisher' => ['@id' => $seoSiteUrl . '/#organization'],
        'inLanguage' => 'en-US',
    ];

    if ($seoRouteName === 'services') {
        $seoSchemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'serviceType' => 'Business Process Outsourcing',
            'provider' => ['@id' => $seoSiteUrl . '/#organization'],
            'areaServed' => ['@type' => 'Country', 'name' => 'United States'],
            'name' => 'Dedicated Offshore Teams',
            'description' => $seoDescription,
            'url' => $seoCanonical,
            'hasOfferCatalog' => [
                '@type' => 'OfferCatalog',
                'name' => 'CorePathBPO Services',
                'itemListElement' => array_map(fn ($s) => [
                    '@type' => 'Offer',
                    'itemOffered' => ['@type' => 'Service', 'name' => $s],
                ], config('seo.services', [])),
            ],
        ];
    }

    if ($seoRouteName === 'faq') {
        $seoSchemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($q) => [
                '@type' => 'Question',
                'name' => $q['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['answer']],
            ], config('seo.faq', [])),
        ];
    }

    if ($seoRouteName === 'contact') {
        $seoSchemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
            'url' => $seoCanonical,
            'about' => ['@id' => $seoSiteUrl . '/#organization'],
        ];
    }

    if ($seoRouteName === 'about') {
        $seoSchemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            'url' => $seoCanonical,
            'about' => ['@id' => $seoSiteUrl . '/#organization'],
        ];
    }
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
            <title data-inertia>{{ $seoTitle }}</title>
            <meta data-inertia head-key="description" name="description" content="{{ $seoDescription }}">
            <link data-inertia head-key="canonical" rel="canonical" href="{{ $seoCanonical }}">
            <meta data-inertia head-key="og:type" property="og:type" content="{{ $seoType }}">
            <meta data-inertia head-key="og:site_name" property="og:site_name" content="{{ $seoDefaults['site_name'] }}">
            <meta data-inertia head-key="og:title" property="og:title" content="{{ $seoTitle }}">
            <meta data-inertia head-key="og:description" property="og:description" content="{{ $seoDescription }}">
            <meta data-inertia head-key="og:url" property="og:url" content="{{ $seoCanonical }}">
            <meta data-inertia head-key="og:image" property="og:image" content="{{ $seoImage }}">
            <meta data-inertia head-key="twitter:card" name="twitter:card" content="summary_large_image">
            <meta data-inertia head-key="twitter:title" name="twitter:title" content="{{ $seoTitle }}">
            <meta data-inertia head-key="twitter:description" name="twitter:description" content="{{ $seoDescription }}">
            <meta data-inertia head-key="twitter:image" name="twitter:image" content="{{ $seoImage }}">
        </x-inertia::head>

        @if (isset($seoOverrides['schema']))
            @php($seoSchemas[] = $seoOverrides['schema'])
        @endif

        @foreach ($seoSchemas as $i => $schema)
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
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
