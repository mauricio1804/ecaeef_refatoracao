<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'CAEEF') : config('app.name', 'CAEEF') }}
</title>

<link rel="icon" href="{{ asset('brand/caeef-icon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('brand/caeef-icon-transparent.png') }}">
<meta name="theme-color" content="#b51f3a" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#111418" media="(prefers-color-scheme: dark)">

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
