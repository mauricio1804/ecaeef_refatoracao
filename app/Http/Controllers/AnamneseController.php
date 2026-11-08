<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\Sheet;
use App\Questionnaires\AnamneseQuestionnaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnamneseController extends Controller
{
    public function index(Sheet $sheet): View
    {
        $questionnaires = Questionnaire::query()
            ->orderBy('id', 'asc')
            ->get();

        return view('assessments.index', [
            'sheet' => $sheet,
            'questionnaires' => $questionnaires,
        ]);
    }

    public function show(Sheet $sheet, Questionnaire $questionnaire): View|RedirectResponse
    {
        if ($questionnaire->name === 'Avaliação Funcional') {
            return redirect()->route('avaliacao-funcional.show', [$sheet, $questionnaire]);
        }

        if ($questionnaire->name === 'Perfil Bioquímico') {
            return redirect()->route('perfil-bioquimico.show', [$sheet, $questionnaire]);
        }

        if ($questionnaire->name === 'Uso de Medicamentos Contínuos') {
            return redirect()->route('medicamentosContinuos.index', $sheet);
        }

        $questionnaire->load(['questions' => fn($query) => $query->orderBy('id', 'asc')]);

        $responses = QuestionnaireResponse::query()
            ->where('sheet_id', $sheet->id)
            ->whereIn('question_id', $questionnaire->questions->pluck('id'))
            ->get()
            ->keyBy('question_id');

        if ($questionnaire->name === 'Anamnese') {
            $fields = $this->buildAnamneseFields($questionnaire, $responses);

            return view('assessments.anamnese', [
                'sheet' => $sheet,
                'questionnaire' => $questionnaire,
                'fields' => $fields,
            ]);
        }

        return view('assessments.show', [
            'sheet' => $sheet,
            'questionnaire' => $questionnaire,
            'responses' => $responses,
        ]);
    }

    public function store(Request $request, Sheet $sheet, Questionnaire $questionnaire): RedirectResponse
    {
        if ($questionnaire->name === 'Avaliação Funcional') {
            return redirect()->route('avaliacao-funcional.store', [$sheet, $questionnaire]);
        }

        if ($questionnaire->name === 'Perfil Bioquímico') {
            return redirect()->route('perfil-bioquimico.show', [$sheet, $questionnaire]);
        }

        if ($questionnaire->name === 'Uso de Medicamentos Contínuos') {
            return redirect()->route('medicamentosContinuos.store', $sheet);
        }

        $questionnaire->load(['questions' => fn($query) => $query->orderBy('id', 'asc')]);

        if ($questionnaire->name === 'Anamnese') {
            $fields = AnamneseQuestionnaire::fields();
            $validated = $request->validate(AnamneseQuestionnaire::rules(), [], AnamneseQuestionnaire::attributes());
            $questionsByKey = $questionnaire->questions->keyBy('key');

            DB::transaction(function () use ($sheet, $fields, $questionsByKey, $validated): void {
                foreach ($fields as $field) {
                    $question = $questionsByKey->get($field['name']);

                    if (! $question) {
                        continue;
                    }

                    QuestionnaireResponse::query()->updateOrCreate(
                        [
                            'sheet_id' => $sheet->id,
                            'question_id' => $question->id,
                        ],
                        [
                            'response' => (string) ($validated[$field['name']] ?? ''),
                        ]
                    );
                }
            });

            return redirect()
                ->route('assessments.show', [$sheet, $questionnaire])
                ->with('status', 'Questionário salvo com sucesso.');
        }

        $validated = $request->validate([
            'responses' => ['required', 'array'],
            'responses.*' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($sheet, $questionnaire, $validated): void {
            foreach ($questionnaire->questions as $question) {
                QuestionnaireResponse::query()->updateOrCreate(
                    [
                        'sheet_id' => $sheet->id,
                        'question_id' => $question->id,
                    ],
                    [
                        'response' => $validated['responses'][$question->id] ?? '',
                    ]
                );
            }
        });

        return redirect()
            ->route('assessments.show', [$sheet, $questionnaire])
            ->with('status', 'Questionário salvo com sucesso.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildAnamneseFields(Questionnaire $questionnaire, $responses): array
    {
        $questionsByKey = $questionnaire->questions->keyBy('key');

        return collect(AnamneseQuestionnaire::fields())
            ->map(function (array $field) use ($questionsByKey, $responses) {
                $question = $questionsByKey->get($field['name']);

                $field['question_id'] = $question?->id;
                $field['value'] = $question?->id ? old($field['name'], optional($responses->get($question->id))->response) : old($field['name']);

                return $field;
            })
            ->all();
    }
}
