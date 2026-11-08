<?php

namespace App\Http\Controllers;

use App\Http\Requests\WaitingListRequest;
use App\Models\WaitingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WaitingListController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tab' => ['nullable', Rule::in(['pending', 'contacted'])],
        ]);

        $tab = $validated['tab'] ?? 'pending';
        $search = trim((string) $request->query('search', ''));

        $waitingLists = WaitingList::query()
            ->when(
                $tab === 'contacted',
                fn ($query) => $query->whereNotNull('contacted_at'),
                fn ($query) => $query->whereNull('contacted_at'),
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('priority')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $pendingCount = WaitingList::query()->whereNull('contacted_at')->count();
        $contactedCount = WaitingList::query()->whereNotNull('contacted_at')->count();

        return view('waiting-lists.index', compact(
            'contactedCount',
            'pendingCount',
            'search',
            'tab',
            'waitingLists',
        ));
    }

    public function create(): View
    {
        return view('waiting-lists.create');
    }

    public function store(WaitingListRequest $request): RedirectResponse
    {
        WaitingList::query()->create($request->validated());

        return redirect()
            ->route('waitingLists.index')
            ->with('status', 'Registro adicionado à lista de espera com sucesso.');
    }

    public function edit(WaitingList $waitingList): View
    {
        return view('waiting-lists.edit', compact('waitingList'));
    }

    public function update(WaitingListRequest $request, WaitingList $waitingList): RedirectResponse
    {
        $waitingList->update($request->validated());

        return redirect()
            ->route('waitingLists.index')
            ->with('status', 'Registro da lista de espera atualizado com sucesso.');
    }

    public function destroy(WaitingList $waitingList): RedirectResponse
    {
        $waitingList->delete();

        return redirect()
            ->route('waitingLists.index')
            ->with('status', 'Registro removido da lista de espera com sucesso.');
    }

    public function contactViaWhatsApp(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'waiting_list_id' => [
                'required',
                'integer',
                Rule::exists('waiting_lists', 'id')->whereNull('deleted_at'),
            ],
            'contact_source' => ['nullable', Rule::in(['phone', 'other_contact'])],
        ]);

        $waitingList = WaitingList::query()->findOrFail($validated['waiting_list_id']);
        $contactSource = $validated['contact_source'] ?? 'phone';
        $selectedContact = $contactSource === 'other_contact'
            ? $waitingList->other_contact
            : $waitingList->phone;
        $phone = $selectedContact ? $this->whatsAppPhone($selectedContact) : null;

        if ($phone === null) {
            throw ValidationException::withMessages([
                'waiting_list_id' => 'O contato selecionado não é um telefone válido para o WhatsApp.',
            ]);
        }

        $waitingList->update(['contacted_at' => now()]);

        $message = "Olá, {$waitingList->name}! Tudo bem? Entramos em contato sobre a lista de espera da Clínica Escola de Educação Física.";
        $whatsAppUrl = "https://wa.me/{$phone}?text=".rawurlencode($message);

        if ($request->expectsJson()) {
            return response()->json(['url' => $whatsAppUrl]);
        }

        return redirect()->away($whatsAppUrl);
    }

    public function markSelectedAsContacted(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'waiting_list_ids' => ['required', 'array', 'min:1'],
            'waiting_list_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('waiting_lists', 'id')->whereNull('deleted_at'),
            ],
        ]);

        WaitingList::query()
            ->whereKey($validated['waiting_list_ids'])
            ->whereNull('contacted_at')
            ->update(['contacted_at' => now()]);

        return redirect()
            ->route('waitingLists.index')
            ->with('status', 'Pessoas selecionadas marcadas como contatadas.');
    }

    private function whatsAppPhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === null) {
            return null;
        }

        $digits = ltrim($digits, '0');

        if (in_array(strlen($digits), [10, 11], true)) {
            $digits = '55'.$digits;
        }

        return preg_match('/^55\d{10,11}$/', $digits) === 1 ? $digits : null;
    }
}
