<x-layouts::app :title="__('Treinamentos')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Ficha do aluno</div>
                <h1 class="app-title">Treinamentos</h1>
                <p class="app-subtitle">
                    Acompanhe as fichas de treino vinculadas à ficha de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('sheets.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Voltar para ficha') }}
                </a>
                <a href="{{ route('treinamentos.create', $sheet) }}" wire:navigate class="app-button app-button-primary">
                    <flux:icon.plus class="size-4" />
                    Novo treinamento
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="app-alert-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="app-alert-error">
                <ul class="list-disc space-y-1 ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-3">
            <div class="app-metric">
                <div class="app-metric-label">Aluno</div>
                <div class="app-metric-value">{{ $sheet->student->name }}</div>
            </div>
            <div class="app-metric">
                <div class="app-metric-label">Documento</div>
                <div class="app-metric-value">{{ $sheet->student->document_number }}</div>
            </div>
            <div class="app-metric">
                <div class="app-metric-label">Treinamentos</div>
                <div class="app-metric-value">{{ $sheet->trainingPrograms->count() }}</div>
            </div>
        </div>

        <div class="app-card">
            <div class="app-card-header">
                <h2 class="app-card-title">Treinamentos cadastrados</h2>
                <p class="app-card-description">{{ $sheet->trainingPrograms->count() }} ficha(s) de treino encontrada(s).</p>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @include('treinamentos.partials.list')
            </div>
        </div>
    </div>
</x-layouts::app>
