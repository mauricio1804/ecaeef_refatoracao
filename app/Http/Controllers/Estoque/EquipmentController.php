<?php

namespace App\Http\Controllers\Estoque;

use App\Http\Controllers\Controller;
use App\Http\Requests\Estoque\StoreEquipmentRequest;
use App\Models\Estoque\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $equipments = Equipment::query()
            ->withAvailability()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('asset_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('estoque.equipments.index', compact('equipments', 'search'));
    }

    public function create(): View
    {
        return view('estoque.equipments.create');
    }

    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        Equipment::query()->create($request->validated());

        return redirect()
            ->route('equipments.index')
            ->with('status', 'Equipamento cadastrado com sucesso.');
    }

    public function edit(Equipment $equipment): View
    {
        return view('estoque.equipments.edit', [
            'equipment' => $equipment,
            'unitsInUse' => $equipment->unitsInUse(),
        ]);
    }

    public function update(StoreEquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        DB::transaction(function () use ($request, $equipment): void {
            // Same lock used when a loan is registered, so a loan cannot slip in between the check and the save.
            $locked = Equipment::query()->lockForUpdate()->findOrFail($equipment->id);
            $unitsInUse = $locked->unitsInUse();

            if ($request->integer('stock_quantity') < $unitsInUse) {
                throw ValidationException::withMessages([
                    'stock_quantity' => "A quantidade em estoque não pode ser menor que {$unitsInUse}, pois há {$unitsInUse} unidade(s) emprestada(s) no momento.",
                ]);
            }

            $locked->update($request->validated());
        });

        return redirect()
            ->route('equipments.index')
            ->with('status', 'Equipamento atualizado com sucesso.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        $removed = DB::transaction(function () use ($equipment): bool {
            $locked = Equipment::query()->lockForUpdate()->findOrFail($equipment->id);

            if ($locked->unitsOnOpenLoans() > 0 || $locked->classAllocations()->exists()) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $removed) {
            return redirect()
                ->route('equipments.index')
                ->withErrors(['equipment' => "Não é possível excluir {$equipment->name}: há unidades emprestadas ou reservadas. Confirme a devolução antes de excluir."]);
        }

        return redirect()
            ->route('equipments.index')
            ->with('status', "Equipamento {$equipment->name} excluído com sucesso.");
    }
}
