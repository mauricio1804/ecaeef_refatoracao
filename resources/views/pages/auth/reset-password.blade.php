<x-layouts::auth :title="__('auth.Reset password')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('auth.Reset password')" :description="__('auth.Please enter your new password below')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-6">
            @csrf
            <!-- Token -->
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <!-- Email Address -->
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('auth.Email')"
                type="email"
                required
                autocomplete="email"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('auth.Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('auth.Password')"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('auth.Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('auth.Confirm password')"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="reset-password-button">
                    {{ __('auth.Reset password') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::auth>
