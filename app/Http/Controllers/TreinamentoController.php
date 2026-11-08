<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrainingProgramRequest;
use App\Models\Exercise;
use App\Models\Sheet;
use App\Models\TrainingProgram;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TreinamentoController extends Controller
{
    public function index(Sheet $sheet): View
    {
        $sheet->load([
            'student',
            'trainingPrograms' => fn($query) => $query
                ->with(['trainingProgramExercises.exercise'])
                ->orderByDesc('started_at')
                ->orderByDesc('id'),
        ]);

        return view('treinamentos.index', compact('sheet'));
    }

    public function create(Sheet $sheet): View
    {
        $sheet->load('student');

        return view('treinamentos.create', compact('sheet'));
    }

    public function store(TrainingProgramRequest $request, Sheet $sheet): RedirectResponse
    {
        $this->persistTrainingProgram($sheet, $request->validated());

        return redirect()
            ->route('treinamentos.index', $sheet)
            ->with('status', 'Treinamento cadastrado com sucesso.');
    }

    public function edit(Sheet $sheet, TrainingProgram $treinamento): View
    {
        $treinamento = $this->resolveTrainingProgram($sheet, $treinamento);
        $sheet->load('student');
        $treinamento->load('trainingProgramExercises.exercise');

        return view('treinamentos.edit', compact('sheet', 'treinamento'));
    }

    public function update(TrainingProgramRequest $request, Sheet $sheet, TrainingProgram $treinamento): RedirectResponse
    {
        $treinamento = $this->resolveTrainingProgram($sheet, $treinamento);

        $this->persistTrainingProgram($sheet, $request->validated(), $treinamento);

        return redirect()
            ->route('treinamentos.index', $sheet)
            ->with('status', 'Treinamento atualizado com sucesso.');
    }

    public function destroy(Sheet $sheet, TrainingProgram $treinamento): RedirectResponse
    {
        $treinamento = $this->resolveTrainingProgram($sheet, $treinamento);
        $treinamento->delete();

        return redirect()
            ->route('treinamentos.index', $sheet)
            ->with('status', 'Treinamento removido com sucesso.');
    }

    /**
     * @param array{
     *     started_at: string,
     *     ended_at: string,
     *     comment: string|null,
     *     exercises: array<int, array{name: string, series: int, intensity: int, repetition_number: int, time_interval: int}>
     * } $validated
     */
    private function persistTrainingProgram(Sheet $sheet, array $validated, ?TrainingProgram $trainingProgram = null): TrainingProgram
    {
        return DB::transaction(function () use ($sheet, $validated, $trainingProgram) {
            $trainingProgram ??= new TrainingProgram(['sheet_id' => $sheet->id]);

            $trainingProgram->fill([
                'sheet_id' => $sheet->id,
                'started_at' => Carbon::parse($validated['started_at'])->startOfDay(),
                'ended_at' => Carbon::parse($validated['ended_at'])->endOfDay(),
                'comment' => $validated['comment'] ?? null,
            ])->save();

            $trainingProgram->trainingProgramExercises()->delete();

            foreach ($validated['exercises'] as $exerciseData) {
                $exercise = Exercise::query()->firstOrCreate([
                    'name' => trim($exerciseData['name']),
                ]);

                $trainingProgram->trainingProgramExercises()->create([
                    'exercise_id' => $exercise->id,
                    'series' => $exerciseData['series'],
                    'intensity' => $exerciseData['intensity'],
                    'repetition_number' => $exerciseData['repetition_number'],
                    'time_interval' => $exerciseData['time_interval'],
                ]);
            }

            return $trainingProgram;
        });
    }

    private function resolveTrainingProgram(Sheet $sheet, TrainingProgram $trainingProgram): TrainingProgram
    {
        return $sheet->trainingPrograms()->whereKey($trainingProgram->id)->firstOrFail();
    }
}
