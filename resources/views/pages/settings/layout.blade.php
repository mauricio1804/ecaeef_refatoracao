@props([
    'heading' => '',
    'subheading' => '',
    'contentClass' => 'max-w-lg',
])

<div class="app-card flex items-start overflow-hidden max-md:flex-col">
    <div class="w-full shrink-0 border-b border-zinc-200 p-4 dark:border-zinc-800 md:w-56 md:border-b-0 md:border-e md:p-5">
        <flux:navlist aria-label="{{ __('settings.Settings') }}">
            <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('settings.Profile') }}</flux:navlist.item>
            <flux:navlist.item :href="route('security.edit')" wire:navigate>{{ __('settings.Security') }}</flux:navlist.item>
            <flux:navlist.item :href="route('appearance.edit')" wire:navigate>{{ __('settings.Appearance') }}</flux:navlist.item>
            @can('admin')
                <flux:navlist.item :href="route('teachers.index')" wire:navigate>{{ __('settings.Teachers') }}</flux:navlist.item>
                <flux:navlist.item :href="route('admin.index')" wire:navigate>{{ __('settings.Admin') }}</flux:navlist.item>
                <flux:navlist.item :href="route('audit.index')" wire:navigate>{{ __('settings.Audit') }}</flux:navlist.item>
            @endcan
        </flux:navlist>
    </div>

    <div class="min-w-0 flex-1 self-stretch p-5 sm:p-6">
        <h2 class="app-card-title">{{ $heading ?? '' }}</h2>
        <p class="app-card-description">{{ $subheading ?? '' }}</p>

        <div @class(['mt-5 w-full', $contentClass])>
            {{ $slot }}
        </div>
    </div>
</div>
