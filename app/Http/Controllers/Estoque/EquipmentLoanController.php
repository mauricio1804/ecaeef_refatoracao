<?php

namespace App\Http\Controllers\Estoque;

use App\Actions\Estoque\CreateEquipmentLoan;
use App\Actions\Estoque\ReturnEquipmentLoan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Estoque\StoreEquipmentLoanRequest;
use App\Models\Estoque\Enums\EquipmentLoanStatus;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\Estoque\Loanee;
use App\Models\Estoque\EquipmentLoanItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentLoanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tab' => ['nullable', 'in:open,history'],
        ]);

        $tab = $validated['tab'] ?? 'open';
        $search = trim((string) $request->query('search', ''));
        $returned = EquipmentLoanStatus::Returned->value;

        $loans = EquipmentLoan::query()
            ->with(['loanee', 'registeredBy', 'items.equipment'])
            ->when(
                $tab === 'history',
                fn ($query) => $query->where('status', $returned)->latest('returned_at'),
                fn ($query) => $query->where('status', '!=', $returned)->orderBy('due_at'),
            )
            ->when($search !== '', function ($query) use ($search) {
                $digits = preg_replace('/\D/', '', $search) ?: $search;

                // IN (subconsulta) deixa o MySQL resolver cada busca uma vez só; com "EXISTS ... OR EXISTS ..." ele
                // repetia as duas subconsultas para cada empréstimo da tabela.
                $query->where(fn ($query) => $query
                    ->whereIn('loanee_id', Loanee::query()->select('id')->where(fn ($query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('cpf', 'like', "%{$digits}%")))
                    // Também encontra pelo equipamento, inclusive os que já foram excluídos do estoque.
                    ->orWhereIn('id', EquipmentLoanItem::query()->select('loan_id')->whereIn(
                        'equipment_id',
                        Equipment::withTrashed()->select('id')->where(fn ($query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('asset_number', 'like', "%{$search}%")),
                    )));
            })
            ->paginate(15)
            ->withQueryString();

        $openCount = EquipmentLoan::query()->where('status', '!=', $returned)->count();
        $historyCount = EquipmentLoan::query()->where('status', $returned)->count();

        return view('estoque.equipment-loans.index', compact('loans', 'search', 'tab', 'openCount', 'historyCount'));
    }

    public function create(): View
    {
        $equipments = Equipment::query()
            ->withAvailability()
            ->orderBy('name')
            ->get();

        return view('estoque.equipment-loans.create', compact('equipments'));
    }

    public function store(StoreEquipmentLoanRequest $request, CreateEquipmentLoan $createEquipmentLoan): RedirectResponse
    {
        $createEquipmentLoan->handle($request->validated(), $request->user());

        return redirect()
            ->route('equipmentLoans.index')
            ->with('status', 'Empréstimo registrado com sucesso.');
    }

    public function confirmReturn(Request $request, EquipmentLoan $equipmentLoan, ReturnEquipmentLoan $returnEquipmentLoan): RedirectResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'in:calendar'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $returned = $returnEquipmentLoan->handle($equipmentLoan);

        // A devolução pode ser confirmada pelo calendário; nesse caso volta para o mesmo mês.
        $redirect = ($validated['from'] ?? null) === 'calendar'
            ? redirect()->route('appointments.index', ['month' => $validated['month'] ?? $equipmentLoan->due_at->format('Y-m')])
            : redirect()->route('equipmentLoans.index');

        return $redirect
            ->with('status', $returned
                ? 'Devolução confirmada e equipamentos liberados no estoque.'
                : 'Este empréstimo já estava devolvido.');
    }
}
