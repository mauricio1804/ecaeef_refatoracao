<x-layouts::app :title="__('Questionário')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Questionário</div>
                <h1 class="app-title">{{ $questionnaire->name }}</h1>
                <p class="app-subtitle">
                    Responda os campos abaixo para a ficha de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Voltar') }}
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

        <form action="{{ route('assessments.store', [$sheet, $questionnaire]) }}" method="POST" class="app-card">
            @csrf

            <div class="app-card-header">
                <h2 class="app-card-title">Respostas</h2>
                <p class="app-card-description">Use respostas claras e objetivas para facilitar a leitura posterior.</p>
            </div>

            <div class="space-y-5 p-5 sm:p-6">
                @foreach ($questionnaire->questions as $question)
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950">
                        <label for="question-{{ $question->id }}" class="app-label">
                            <span class="text-accent dark:text-accent-content">{{ $loop->iteration }}.</span>
                            {{ $question->question }}
                        </label>
                        <textarea id="question-{{ $question->id }}" name="responses[{{ $question->id }}]" rows="3" class="app-input mt-2">{{ old('responses.' . $question->id, optional($responses->get($question->id))->response) }}</textarea>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    {{ __('Cancelar') }}
                </a>
                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    {{ __('Salvar respostas') }}
                </button>
            </div>
        </form>
    </div>
</x-layouts::app>
