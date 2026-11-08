<x-layouts::auth :title="__('auth.Confirm password')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('auth.Confirm password')"
            :description="__('auth.This is a secure area of the application. Please confirm your password before continuing.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-6">
            @csrf

            <flux:input
                name="password"
                :label="__('auth.Password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('auth.Password')"
                viewable
            />

            <flux:button variant="primary" type="submit" class="w-full" data-test="confirm-password-button">
                {{ __('auth.Confirm') }}
            </flux:button>
        </form>
    </div>
</x-layouts::auth>
