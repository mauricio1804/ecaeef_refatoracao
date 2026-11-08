@props([
'sidebar' => false,
])

@if($sidebar)
<flux:sidebar.brand name="CAEEF" {{ $attributes->merge(['class' => 'font-semibold tracking-normal text-zinc-950
    dark:text-zinc-50']) }}>
    <x-slot name="logo" class="brand-logo-mark h-10 w-14 px-1.5 py-1">
        <x-app-logo-icon class="h-full w-full" />
    </x-slot>
</flux:sidebar.brand>
@else
<flux:brand name="CAEEF" {{ $attributes->merge(['class' => 'font-semibold tracking-normal text-zinc-950
    dark:text-zinc-50']) }}>
    <x-slot name="logo" class="brand-logo-mark h-10 w-14 px-1.5 py-1">
        <x-app-logo-icon class="h-full w-full" />
    </x-slot>
</flux:brand>
@endif
