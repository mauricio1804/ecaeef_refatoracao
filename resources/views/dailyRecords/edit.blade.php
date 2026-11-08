<x-layouts::app :title="__('Edit Daily Record')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Avaliação diária</div>
                <h1 class="app-title">{{ __('Edit daily record') }}</h1>
                <p class="app-subtitle">
                    Atualize o registro de {{ $dailyRecord->created_at->format('d/m/Y H:i') }} da ficha de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('sheets.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    Voltar para ficha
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

        <form method="POST" action="{{ route('dailyRecords.update', [$sheet, $dailyRecord]) }}" class="app-stack">
            @csrf
            @method('PUT')

            <div class="app-card">
                <div class="app-card-header">
                    <h2 class="app-card-title">{{ __('Record information') }}</h2>
                    <p class="app-card-description">Revise os dados antes de salvar a alteração.</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <flux:input name="pse" type="number" :label="__('PSE').' ('.\App\Models\DailyRecord::PSE_MIN.' a '.\App\Models\DailyRecord::PSE_MAX.')'" :min="\App\Models\DailyRecord::PSE_MIN" :max="\App\Models\DailyRecord::PSE_MAX" :value="old('pse', $dailyRecord->pse)" required />
                    <flux:input name="systolic_pressure" type="number" :label="__('Systolic pressure')" :value="old('systolic_pressure', $dailyRecord->systolic_pressure)" required />
                    <flux:input name="diastolic_pressure" type="number" :label="__('Diastolic pressure')" :value="old('diastolic_pressure', $dailyRecord->diastolic_pressure)" required />
                    <flux:input name="max_heart_rate" type="number" :label="__('Max heart rate')" :value="old('max_heart_rate', $dailyRecord->max_heart_rate)" required />
                    <flux:input name="resting_heart_rate" type="number" :label="__('Resting heart rate')" :value="old('resting_heart_rate', $dailyRecord->resting_heart_rate)" required />

                    <div class="space-y-2 sm:col-span-2">
                        <label for="comment" class="app-label">{{ __('Comment') }}</label>
                        <textarea id="comment" name="comment" rows="4" class="app-input">{{ old('comment', $dailyRecord->comment) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('sheets.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    {{ __('Cancel') }}
                </a>

                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    {{ __('Save') }}
                </button>
            </div>
        </form>
    </div>
</x-layouts::app>
