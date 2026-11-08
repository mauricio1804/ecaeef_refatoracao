<x-layouts::app :title="__('New Student')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Cadastro</div>
                <h1 class="app-title">{{ __('New student') }}</h1>
                <p class="app-subtitle">
                    Cadastre os dados pessoais, endereço e contato de emergência do aluno.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('students.index') }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Back to list') }}
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="app-alert-error">
                <ul class="list-disc space-y-1 ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('students.partials.form', ['student' => null])
    </div>
</x-layouts::app>
