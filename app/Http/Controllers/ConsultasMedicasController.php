<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsultaMedicaRequest;
use App\Models\ConsultaMedica;
use App\Models\Sheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ConsultasMedicasController extends Controller
{
    public function index(Sheet $sheet): View
    {
        $sheet->load([
            'student',
            'consultasMedicas' => fn($query) => $query->orderByDesc('data_aproximada')->orderByDesc('id'),
        ]);

        return view('consultas-medicas.index', [
            'sheet' => $sheet,
            'consultas' => $sheet->consultasMedicas,
            'consultaEdicao' => null,
        ]);
    }

    public function store(ConsultaMedicaRequest $request, Sheet $sheet): RedirectResponse
    {
        ConsultaMedica::query()->create([
            ...$request->validated(),
            'sheet_id' => $sheet->id,
        ]);

        return redirect()
            ->route('consultasMedicas.index', $sheet)
            ->with('status', 'Consulta cadastrada com sucesso.');
    }

    public function edit(Sheet $sheet, ConsultaMedica $consulta): View
    {
        $consulta = $this->resolveConsulta($sheet, $consulta);

        $sheet->load([
            'student',
            'consultasMedicas' => fn($query) => $query->orderByDesc('data_aproximada')->orderByDesc('id'),
        ]);

        return view('consultas-medicas.index', [
            'sheet' => $sheet,
            'consultas' => $sheet->consultasMedicas,
            'consultaEdicao' => $consulta,
        ]);
    }

    public function update(ConsultaMedicaRequest $request, Sheet $sheet, ConsultaMedica $consulta): RedirectResponse
    {
        $consulta = $this->resolveConsulta($sheet, $consulta);

        $consulta->update($request->validated());

        return redirect()
            ->route('consultasMedicas.index', $sheet)
            ->with('status', 'Consulta atualizada com sucesso.');
    }

    private function resolveConsulta(Sheet $sheet, ConsultaMedica $consulta): ConsultaMedica
    {
        return $sheet->consultasMedicas()->whereKey($consulta->id)->firstOrFail();
    }
}
