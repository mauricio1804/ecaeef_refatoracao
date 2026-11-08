<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\Sheet;
use App\Questionnaires\PerfilBioquimicoQuestionnaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PerfilBioquimicoController extends Controller
{
    public function show(Sheet $sheet, Questionnaire $questionnaire): View
    {
        $questionnaire->load(['questions' => fn($query) => $query->orderBy('id', 'asc')]);

        $responses = QuestionnaireResponse::query()
            ->where('sheet_id', $sheet->id)
            ->whereIn('question_id', $questionnaire->questions->pluck('id'))
            ->get()
            ->keyBy('question_id');

        return view('assessments.perfil-bioquimico', [
            'sheet' => $sheet,
            'questionnaire' => $questionnaire,
            'sections' => $this->buildFields($questionnaire, $responses),
        ]);
    }

    public function store(Request $request, Sheet $sheet, Questionnaire $questionnaire): RedirectResponse
    {
        $questionnaire->load(['questions' => fn($query) => $query->orderBy('id', 'asc')]);

        $definitions = PerfilBioquimicoQuestionnaire::sections();
        $validated = $request->validate(PerfilBioquimicoQuestionnaire::rules(), [], PerfilBioquimicoQuestionnaire::attributes());
        $questionsByKey = $questionnaire->questions->keyBy('key');

        DB::transaction(function () use ($sheet, $definitions, $questionsByKey, $validated): void {
            foreach ($definitions as $section) {
                foreach ($section['fields'] as $field) {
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
            }
        });

        return redirect()
            ->route('perfil-bioquimico.show', [$sheet, $questionnaire])
            ->with('status', 'Perfil bioquímico salvo com sucesso.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildFields(Questionnaire $questionnaire, $responses): array
    {
        $questionsByKey = $questionnaire->questions->keyBy('key');

        return collect(PerfilBioquimicoQuestionnaire::sections())
            ->map(function (array $section) use ($questionsByKey, $responses) {
                $section['fields'] = collect($section['fields'])
                    ->map(function (array $field) use ($questionsByKey, $responses) {
                        $question = $questionsByKey->get($field['name']);

                        $field['question_id'] = $question?->id;
                        $field['value'] = $question?->id
                            ? old($field['name'], optional($responses->get($question->id))->response)
                            : old($field['name']);

                        return $field;
                    })
                    ->all();

                return $section;
            })
            ->all();
    }
}
