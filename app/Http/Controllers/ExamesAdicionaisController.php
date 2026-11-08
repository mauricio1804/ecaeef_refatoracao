<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExameAdicionalRequest;
use App\Models\ExameAdicional;
use App\Models\Sheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExamesAdicionaisController extends Controller
{
    public function index(Sheet $sheet): View
    {
        $sheet->load([
            'student',
            'examesAdicionais' => fn($query) => $query->orderByDesc('data_exame')->orderByDesc('id'),
        ]);

        return view('exames-adicionais.index', [
            'sheet' => $sheet,
            'exames' => $sheet->examesAdicionais,
            'exameEdicao' => null,
        ]);
    }

    public function store(ExameAdicionalRequest $request, Sheet $sheet): RedirectResponse
    {
        ExameAdicional::query()->create([
            ...$request->validated(),
            'sheet_id' => $sheet->id,
        ]);

        return redirect()
            ->route('examesAdicionais.index', $sheet)
            ->with('status', 'Exame cadastrado com sucesso.');
    }

    public function edit(Sheet $sheet, ExameAdicional $exame): View
    {
        $exame = $this->resolveExame($sheet, $exame);

        $sheet->load([
            'student',
            'examesAdicionais' => fn($query) => $query->orderByDesc('data_exame')->orderByDesc('id'),
        ]);

        return view('exames-adicionais.index', [
            'sheet' => $sheet,
            'exames' => $sheet->examesAdicionais,
            'exameEdicao' => $exame,
        ]);
    }

    public function update(ExameAdicionalRequest $request, Sheet $sheet, ExameAdicional $exame): RedirectResponse
    {
        $exame = $this->resolveExame($sheet, $exame);

        $exame->update($request->validated());

        return redirect()
            ->route('examesAdicionais.index', $sheet)
            ->with('status', 'Exame atualizado com sucesso.');
    }

    private function resolveExame(Sheet $sheet, ExameAdicional $exame): ExameAdicional
    {
        return $sheet->examesAdicionais()->whereKey($exame->id)->firstOrFail();
    }
}
