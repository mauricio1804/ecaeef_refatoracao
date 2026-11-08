<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200/80 bg-white/86 shadow-sm shadow-zinc-950/5 backdrop-blur dark:border-white/10 dark:bg-zinc-950/82 dark:shadow-black/20">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('home') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('home')" :current="request()->routeIs('home')" wire:navigate>
                        {{ __('Home') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="users" :href="route('students.index')" :current="request()->routeIs('students.*')" wire:navigate>
                        {{ __('Students') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="calendar-days" :href="route('appointments.index')" :current="request()->routeIs('appointments.*')" wire:navigate>
                        Calendário
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="clipboard-document-list" :href="route('waitingLists.index')" :current="request()->routeIs('waitingLists.*')" wire:navigate>
                        Lista de espera
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group heading="Estoque" class="grid">
                    <flux:sidebar.item icon="arrows-right-left" :href="route('equipmentLoans.index')" :current="request()->routeIs('equipmentLoans.*')" wire:navigate>
                        Empréstimos
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="wrench-screwdriver" :href="route('equipments.index')" :current="request()->routeIs('equipments.*')" wire:navigate>
                        Equipamentos
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="border-b border-zinc-200/80 bg-white/86 backdrop-blur lg:hidden dark:border-white/10 dark:bg-zinc-950/82">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('students.index')" icon="users" wire:navigate>
                            {{ __('Students') }}
                        </flux:menu.item>

                        <flux:menu.item :href="route('appointments.index')" icon="calendar-days" wire:navigate>
                            Calendário
                        </flux:menu.item>

                        <flux:menu.item :href="route('waitingLists.index')" icon="clipboard-document-list" wire:navigate>
                            Lista de espera
                        </flux:menu.item>

                        <flux:menu.item :href="route('equipmentLoans.index')" icon="arrows-right-left" wire:navigate>
                            Empréstimos
                        </flux:menu.item>

                        <flux:menu.item :href="route('equipments.index')" icon="wrench-screwdriver" wire:navigate>
                            Equipamentos
                        </flux:menu.item>

                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @fluxScripts
    </body>
</html>
