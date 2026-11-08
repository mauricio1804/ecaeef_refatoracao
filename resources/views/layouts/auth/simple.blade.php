<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen antialiased">
    <div class="flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
        <div class="flex w-full max-w-sm flex-col gap-4">
            <a href="{{ route('home') }}" class="flex flex-col items-center gap-2 font-medium" wire:navigate>
                <span class="brand-logo-mark mb-1 h-14 w-24 px-2 py-1.5">
                    <x-app-logo-icon class="h-full w-full" />
                </span>
                <span class="sr-only">{{ config('app.name', 'CAEEF') }}</span>
            </a>
            <div class="brand-auth-surface flex flex-col gap-6 px-8 py-7">
                <span class="brand-watermark"></span>
                {{ $slot }}
            </div>
        </div>
    </div>
    @fluxScripts
</body>

</html>
