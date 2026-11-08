<x-layouts::app :title="__('front.dashboard')">
    <div class="app-shell">
        <div class="app-stack">
            <section class="app-header">
                <div>
                    <p class="app-eyebrow">Clínica Escola de Educação Física</p>
                    <h1 class="app-title">{{ __('front.dashboard') }}</h1>
                    <p class="app-subtitle">
                        Acompanhe alunos, listas de espera e rotinas clínicas em um ambiente mais limpo e confortável.
                    </p>
                </div>

                <img src="{{ asset('brand/caeef-logo-transparent.png') }}" alt="CAEEF"
                    class="hidden h-20 w-44 object-contain object-center opacity-85 dark:opacity-75 sm:block">
            </section>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('students.index') }}" wire:navigate
                    class="app-card group p-5 transition hover:-translate-y-0.5 hover:border-accent/35 hover:shadow-md">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="app-metric-label">Cadastro</p>
                            <h2 class="mt-2 text-lg font-semibold text-zinc-950 dark:text-white">Alunos</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Gerencie dados, fichas e
                                avaliações.</p>
                        </div>
                        <span
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-800 transition group-hover:bg-accent group-hover:text-white dark:bg-red-950/40 dark:text-red-200">
                            <flux:icon.users class="size-5" />
                        </span>
                    </div>
                </a>

                <a href="{{ route('waitingLists.index') }}" wire:navigate
                    class="app-card group p-5 transition hover:-translate-y-0.5 hover:border-accent/35 hover:shadow-md">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="app-metric-label">Atendimento</p>
                            <h2 class="mt-2 text-lg font-semibold text-zinc-950 dark:text-white">Lista de espera</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Priorize contatos e novas
                                admissões.</p>
                        </div>
                        <span
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-800 transition group-hover:bg-accent group-hover:text-white dark:bg-red-950/40 dark:text-red-200">
                            <flux:icon.clipboard-document-list class="size-5" />
                        </span>
                    </div>
                </a>

                <a href="{{ route('appointments.index') }}" wire:navigate
                    class="app-card group p-5 transition hover:-translate-y-0.5 hover:border-accent/35 hover:shadow-md">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="app-metric-label">Calendário</p>
                            <h2 class="mt-2 text-lg font-semibold text-zinc-950 dark:text-white">Calendário</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Visualize e cadastre atendimentos
                            </p>
                        </div>
                        <span
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-800 transition group-hover:bg-accent group-hover:text-white dark:bg-red-950/40 dark:text-red-200">
                            <flux:icon.calendar-days class="size-5" />
                        </span>
                    </div>
                </a>

                <a href="{{ route('equipmentLoans.index') }}" wire:navigate
                    class="app-card group p-5 transition hover:-translate-y-0.5 hover:border-accent/35 hover:shadow-md">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="app-metric-label">Estoque</p>
                            <h2 class="mt-2 text-lg font-semibold text-zinc-950 dark:text-white">Empréstimos</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Acompanhe retiradas, prazos e
                                devoluções.</p>
                        </div>
                        <span
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-800 transition group-hover:bg-accent group-hover:text-white dark:bg-red-950/40 dark:text-red-200">
                            <flux:icon.arrows-right-left class="size-5" />
                        </span>
                    </div>
                </a>

                <a href="{{ route('equipments.index') }}" wire:navigate
                    class="app-card group p-5 transition hover:-translate-y-0.5 hover:border-accent/35 hover:shadow-md">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="app-metric-label">Estoque</p>
                            <h2 class="mt-2 text-lg font-semibold text-zinc-950 dark:text-white">Equipamentos</h2>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Consulte patrimônio e quantidades
                                cadastradas.</p>
                        </div>
                        <span
                            class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-800 transition group-hover:bg-accent group-hover:text-white dark:bg-red-950/40 dark:text-red-200">
                            <flux:icon.wrench-screwdriver class="size-5" />
                        </span>
                    </div>
                </a>
            </div>

            <section class="app-card overflow-hidden">
                <div class="grid gap-0 lg:grid-cols-[1.15fr_0.85fr]">
                    <div class="p-6 sm:p-8">
                        <p class="app-eyebrow">Experiência CAEEF</p>
                        <h2 class="mt-2 text-xl font-semibold text-zinc-950 dark:text-white">Atendimentos e cuidado com
                            as pessoas</h2>
                        <p class="mt-3 max-w-2xl text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                            Todo cuidado mostrado em forma de pequenas ações.
                        </p>
                    </div>

                    <div
                        class="relative min-h-56 overflow-hidden border-t border-zinc-200 bg-[#111418] lg:border-l lg:border-t-0 dark:border-white/10">
                        <img src="{{ asset('brand/caeef-icon-transparent.png') }}" alt="" aria-hidden="true"
                            class="absolute inset-0 m-auto h-48 w-72 object-contain opacity-80">
                        <div class="absolute inset-x-0 bottom-0 h-24 bg-linear-to-t from-[#111418] to-transparent">
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts::app>
