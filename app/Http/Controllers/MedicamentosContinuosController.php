<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicamentoContinuoRequest;
use App\Models\MedicamentoContinuo;
use App\Models\Sheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MedicamentosContinuosController extends Controller
{
    public function index(Sheet $sheet): View
    {
        $sheet->load([
            'student',
            'medicamentosContinuos' => fn($query) => $query->orderByDesc('inicio')->orderByDesc('id'),
        ]);

        return view('medicamentos-continuos.index', [
            'sheet' => $sheet,
            'medicamentos' => $sheet->medicamentosContinuos,
            'medicamentoEdicao' => null,
        ]);
    }

    public function store(MedicamentoContinuoRequest $request, Sheet $sheet): RedirectResponse
    {
        MedicamentoContinuo::query()->create([
            ...$request->validated(),
            'sheet_id' => $sheet->id,
        ]);

        return redirect()
            ->route('medicamentosContinuos.index', $sheet)
            ->with('status', 'Medicamento cadastrado com sucesso.');
    }

    public function edit(Sheet $sheet, MedicamentoContinuo $medicamento): View
    {
        $medicamento = $this->resolveMedication($sheet, $medicamento);

        $sheet->load([
            'student',
            'medicamentosContinuos' => fn($query) => $query->orderByDesc('inicio')->orderByDesc('id'),
        ]);

        return view('medicamentos-continuos.index', [
            'sheet' => $sheet,
            'medicamentos' => $sheet->medicamentosContinuos,
            'medicamentoEdicao' => $medicamento,
        ]);
    }

    public function update(MedicamentoContinuoRequest $request, Sheet $sheet, MedicamentoContinuo $medicamento): RedirectResponse
    {
        $medicamento = $this->resolveMedication($sheet, $medicamento);

        $medicamento->update($request->validated());

        return redirect()
            ->route('medicamentosContinuos.index', $sheet)
            ->with('status', 'Medicamento atualizado com sucesso.');
    }

    private function resolveMedication(Sheet $sheet, MedicamentoContinuo $medicamento): MedicamentoContinuo
    {
        return $sheet->medicamentosContinuos()->whereKey($medicamento->id)->firstOrFail();
    }
}
