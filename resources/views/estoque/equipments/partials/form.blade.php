@php
    $value = fn (string $field, mixed $default = null) => old($field, $equipment?->{$field} ?? $default);
@endphp

<div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
    <div class="space-y-2 sm:col-span-2">
        <label for="name" class="app-label">Nome<span class="app-required">*</span></label>
        <input id="name" name="name" type="text" maxlength="255" value="{{ $value('name') }}" class="app-input" required autofocus>
    </div>

    <div class="space-y-2">
        <label for="asset_number" class="app-label">Número de patrimônio<span class="app-required">*</span></label>
        <input id="asset_number" name="asset_number" type="text" maxlength="255" value="{{ $value('asset_number') }}" class="app-input" required>
    </div>

    <div class="space-y-2">
        <label for="stock_quantity" class="app-label">Quantidade em estoque<span class="app-required">*</span></label>
        <input id="stock_quantity" name="stock_quantity" type="number" min="{{ $unitsInUse ?? 0 }}" max="2147483647" step="1"
            value="{{ $value('stock_quantity', 0) }}" class="app-input" required>
        @isset($unitsInUse)
            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                @if ($unitsInUse > 0)
                    {{ $unitsInUse }} unidade(s) emprestada(s) no momento — a quantidade não pode ficar abaixo disso.
                @else
                    Nenhuma unidade emprestada no momento.
                @endif
            </p>
        @endisset
    </div>

    <div class="space-y-2 sm:col-span-2">
        <label for="description" class="app-label">Descrição<span class="app-required">*</span></label>
        <textarea id="description" name="description" rows="4" maxlength="255" class="app-input" required>{{ $value('description') }}</textarea>
        <p class="text-xs text-zinc-500 dark:text-zinc-400">Informe detalhes que facilitem a identificação do equipamento.</p>
    </div>
</div>
