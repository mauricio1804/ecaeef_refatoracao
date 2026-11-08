<x-layouts::app :title="__('Edit student')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Edição</div>
                <h1 class="app-title">{{ $student->name }}</h1>
                <p class="app-subtitle">
                    Atualize os dados pessoais, endereço e contato de emergência do aluno.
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

        @include('students.partials.form', ['student' => $student])
    </div>
</x-layouts::app>
