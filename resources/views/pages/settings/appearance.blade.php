<?php

use Livewire\Component;
use Livewire\Attributes\Title;

new #[Title('Configurações de aparência')] class extends Component {
    //
}; ?>

<section class="app-shell app-stack">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('settings.Appearance settings') }}</flux:heading>

    <x-pages::settings.layout :heading="__('settings.Appearance')" :subheading="__('settings.Update the appearance settings for your account')">
        <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
            <flux:radio value="light" icon="sun">{{ __('settings.Light') }}</flux:radio>
            <flux:radio value="dark" icon="moon">{{ __('settings.Dark') }}</flux:radio>
            <flux:radio value="system" icon="computer-desktop">{{ __('settings.System') }}</flux:radio>
        </flux:radio.group>
    </x-pages::settings.layout>
</section>
