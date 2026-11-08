@php
    $isEditing = isset($waitingList);
@endphp

@if ($errors->any())
    <div class="app-alert-error">
        <ul class="list-disc space-y-1 ps-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="app-card">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="app-card-header">
        <h2 class="app-card-title">Dados do contato</h2>
        <p class="app-card-description">Prioridades menores aparecem primeiro na listagem.</p>
    </div>

    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
        <div class="space-y-2 sm:col-span-2">
            <label for="name" class="app-label">Nome<span class="app-required">*</span></label>
            <input id="name" name="name" type="text" maxlength="255" value="{{ old('name', $isEditing ? $waitingList->name : '') }}" class="app-input" required>
        </div>

        <div class="space-y-2">
            <label for="priority" class="app-label">Prioridade<span class="app-required">*</span></label>
            <input id="priority" name="priority" type="number" min="0" max="32767" value="{{ old('priority', $isEditing ? $waitingList->priority : '') }}" class="app-input" required>
        </div>

        <div class="space-y-2">
            <label for="phone" class="app-label">Telefone<span class="app-required">*</span></label>
            <input id="phone" name="phone" type="text" maxlength="50" value="{{ old('phone', $isEditing ? $waitingList->phone : '') }}" class="app-input" required>
        </div>

        <div class="space-y-2">
            <label for="other_contact" class="app-label">Outro contato</label>
            <input id="other_contact" name="other_contact" type="text" maxlength="255" value="{{ old('other_contact', $isEditing ? $waitingList->other_contact : '') }}" class="app-input">
        </div>

        <div class="space-y-2 sm:col-span-2">
            <label for="comment" class="app-label">Comentário</label>
            <textarea id="comment" name="comment" rows="4" class="app-input">{{ old('comment', $isEditing ? $waitingList->comment : '') }}</textarea>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
        <a href="{{ route('waitingLists.index') }}" wire:navigate class="app-button app-button-secondary">
            Cancelar
        </a>
        <button type="submit" class="app-button app-button-primary">
            <flux:icon.check class="size-4" />
            {{ $submitLabel }}
        </button>
    </div>
</form>
