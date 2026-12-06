<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceFilterRequest;
use App\Models\Appointment;
use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\Sheet;
use App\Models\Student;
use App\Questionnaires\AnamneseQuestionnaire;
use App\Questionnaires\AvaliacaoFuncionalQuestionnaire;
use App\Questionnaires\PerfilBioquimicoQuestionnaire;
use App\Support\AttendanceReport;
use App\Support\PdfExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly PdfExporter $pdf) {}

    /**
     * Export one questionnaire of the student's assessments.
     */
    public function questionnaire(Sheet $sheet, Questionnaire $questionnaire): Response
    {
        $sheet->load('student');

        $content = match ($questionnaire->name) {
            AnamneseQuestionnaire::NAME => ['sections' => $this->anamneseSections($sheet, $questionnaire)],
            AvaliacaoFuncionalQuestionnaire::NAME => ['sections' => $this->sectionedAnswers($sheet, $questionnaire, AvaliacaoFuncionalQuestionnaire::sections())],
            PerfilBioquimicoQuestionnaire::NAME => ['sections' => $this->sectionedAnswers($sheet, $questionnaire, PerfilBioquimicoQuestionnaire::sections())],
            'Uso de Medicamentos Contínuos' => ['table' => [
                'headers' => ['Nome comercial', 'Nome científico', 'Dosagem', 'Posologia', 'Início'],
                'rows' => $sheet->medicamentosContinuos()->orderByDesc('inicio')->get()
                    ->map(fn ($item) => [$item->nome_comercial, $item->nome_cientifico, $item->dosagem, $item->posologia, $item->inicio?->format('d/m/Y')]),
            ]],
            'Exames Adicionais' => ['table' => [
                'headers' => ['Tipo do exame', 'Data', 'Resultados principais'],
                'rows' => $sheet->examesAdicionais()->orderByDesc('data_exame')->get()
                    ->map(fn ($item) => [$item->tipo_do_exame, $item->data_exame?->format('d/m/Y'), $item->resultados_principais]),
            ]],
            'Quantas Consultas' => ['table' => [
                'headers' => ['Especialidade', 'Data aproximada', 'Motivo'],
                'rows' => $sheet->consultasMedicas()->orderByDesc('data_aproximada')->get()
                    ->map(fn ($item) => [$item->especialidade, $item->data_aproximada?->format('d/m/Y'), $item->motivo]),
            ]],
            default => ['sections' => $this->genericAnswers($sheet, $questionnaire)],
        };

        return $this->pdf->download('exports.questionnaire', [
            'sheet' => $sheet,
            'questionnaire' => $questionnaire,
            ...$content,
        ], "{$questionnaire->name} {$sheet->student->name}");
    }

    /**
     * Export the appointments the student attended, missed or missed with justification.
     */
    public function attendance(AttendanceFilterRequest $request, Sheet $sheet): Response
    {
        $sheet->load(['student', 'user']);
        $filters = $request->validated();

        return $this->pdf->download('exports.attendance', [
            'sheet' => $sheet,
            'report' => AttendanceReport::forSheet($sheet, $filters['from'] ?? null, $filters['to'] ?? null),
            'statuses' => Appointment::statuses(),
            'categories' => Appointment::categories(),
        ], "Frequencia {$sheet->student->name}");
    }

    /**
     * Above this many students the PDF gets too heavy for the server (Dompdf needed ~30 s and ~390 MB
     * for 600 students), so the user is asked to narrow the search or use the spreadsheet.
     */
    public const MAX_STUDENTS_PDF = 100;

    /**
     * Export the registration data of the students (optionally filtered by the list search) as PDF.
     */
    public function students(Request $request): Response|RedirectResponse
    {
        $search = trim((string) $request->query('search', ''));
        $total = Student::query()->search($search)->count();

        if ($total > self::MAX_STUDENTS_PDF) {
            return redirect()
                ->route('students.index', array_filter(['search' => $search]))
                ->withErrors(['export' => 'O PDF aceita até '.self::MAX_STUDENTS_PDF." alunos e esta lista tem {$total}. "
                    .'Use a busca para filtrar ou baixe a planilha, que traz todos os alunos.']);
        }

        $students = Student::query()
            ->with(['assignedSheet.user', ...Student::PROFILE_RELATIONS])
            ->search($search)
            ->orderBy('name')
            ->get();

        return $this->pdf->download('exports.students', compact('students', 'search'), 'Alunos '.now()->format('Y-m-d'));
    }

    /**
     * Export the same data as a spreadsheet (CSV that Excel in Portuguese opens directly: ";" separator and a
     * UTF-8 BOM so accents show correctly). Written in chunks, so memory stays low with any number of students.
     */
    public function studentsSpreadsheet(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $filename = 'alunos-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($search): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $row = function (array $values) use ($out): void {
                // Values starting with = + - @ would be run as formulas by Excel; prefix them with an apostrophe.
                fputcsv($out, array_map(
                    fn ($value) => is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value,
                    $values,
                ), ';', '"', '');
            };

            $row([
                'Nome', 'CPF', 'Nascimento', 'Idade', 'E-mail', 'Telefone', 'Gênero', 'Estado civil', 'Ocupação', 'Aposentado(a)',
                'Escolaridade', 'Renda mensal', 'Situação', 'Rua', 'Número', 'Complemento', 'Bairro', 'Cidade', 'CEP',
                'Contato de emergência', 'Parentesco', 'Telefone de emergência', 'Professor responsável',
            ]);

            Student::query()
                ->with(['assignedSheet.user', ...Student::PROFILE_RELATIONS])
                ->search($search)
                ->orderBy('name')
                ->lazy(500)
                ->each(fn (Student $student) => $row([
                    $student->name,
                    $student->document_number,
                    $student->date_birth?->format('d/m/Y'),
                    $student->date_birth?->age,
                    $student->email,
                    $student->phone,
                    $student->gender?->name,
                    $student->maritalStatus?->name,
                    $student->occupation,
                    $student->retirementStatus?->name,
                    $student->educationLevel?->name,
                    $student->incomeRange?->name,
                    $student->is_active ? 'Ativo' : 'Inativo',
                    $student->street,
                    $student->number,
                    $student->complement,
                    $student->neighborhood,
                    $student->city,
                    $student->zip_code,
                    $student->emergency_contact_name,
                    $student->emergency_contact_kinship,
                    $student->emergency_contact_phone,
                    $student->assignedSheet?->user?->name,
                ]));

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return Collection<string, QuestionnaireResponse>
     */
    private function responsesByKey(Sheet $sheet, Questionnaire $questionnaire): Collection
    {
        return QuestionnaireResponse::query()
            ->with('question')
            ->where('sheet_id', $sheet->id)
            ->whereIn('question_id', $questionnaire->questions()->select('id'))
            ->get()
            ->keyBy(fn (QuestionnaireResponse $response) => $response->question->key ?? $response->question_id);
    }

    /**
     * @return array<int, array{title: string, rows: array<int, array{0: string, 1: string|null}>}>
     */
    private function anamneseSections(Sheet $sheet, Questionnaire $questionnaire): array
    {
        $responses = $this->responsesByKey($sheet, $questionnaire);
        $answer = fn (string $key): ?string => $responses->get($key)?->response;

        $rows = collect(AnamneseQuestionnaire::fields())
            // Follow-up questions only make sense when the main question was answered "Sim".
            ->reject(fn (array $field): bool => isset($field['depends_on']) && $answer($field['depends_on']) !== '1')
            ->map(function (array $field) use ($answer): array {
                $value = $answer($field['name']);

                if ($field['type'] === 'select-bool' && $value !== null && $value !== '') {
                    $value = array_search((int) $value, $field['options'], true) ?: $value;
                }

                return [$field['label'], $value];
            })
            ->values()
            ->all();

        return [['title' => 'Respostas', 'rows' => $rows]];
    }

    /**
     * @param  array<int, array{title: string, fields: array<int, array<string, mixed>>}>  $sections
     * @return array<int, array{title: string, rows: array<int, array{0: string, 1: string|null}>}>
     */
    private function sectionedAnswers(Sheet $sheet, Questionnaire $questionnaire, array $sections): array
    {
        $responses = $this->responsesByKey($sheet, $questionnaire);

        return collect($sections)
            ->map(fn (array $section): array => [
                'title' => $section['title'],
                'rows' => collect($section['fields'])
                    ->map(fn (array $field): array => [$field['label'], $responses->get($field['name'])?->response])
                    ->all(),
            ])
            ->all();
    }

    /**
     * @return array<int, array{title: string, rows: array<int, array{0: string, 1: string|null}>}>
     */
    private function genericAnswers(Sheet $sheet, Questionnaire $questionnaire): array
    {
        $responses = QuestionnaireResponse::query()
            ->where('sheet_id', $sheet->id)
            ->pluck('response', 'question_id');

        $rows = $questionnaire->questions()
            ->orderBy('id')
            ->get()
            ->map(fn ($question): array => [$question->question, $responses->get($question->id)])
            ->all();

        return [['title' => 'Respostas', 'rows' => $rows]];
    }
}
