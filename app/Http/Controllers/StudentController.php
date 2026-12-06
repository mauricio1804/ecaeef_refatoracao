<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StudentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $students = Student::query()
            ->search($search)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('student', compact('students', 'search'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('students.create', $this->formOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StudentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated['is_active'] = true;

        $student = Student::create($validated);

        return redirect()
            ->route('students.index')
            ->with('status', 'Aluno criado com sucesso.');
    }

    /**
     * Deactivate the selected students without permanently removing their data.
     */
    public function deactivate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'exists:students,id'],
        ]);

        Student::whereKey($validated['student_ids'])
            ->get()
            ->each(function (Student $student): void {
                $student->update(['is_active' => false]);
                $student->delete();
            });

        return redirect()
            ->route('students.index')
            ->with('status', 'Aluno(s) desativado(s) com sucesso.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Student $student): View
    {
        return view('students.edit', ['student' => $student, ...$this->formOptions()]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $validated = $request->validated();

        $student->update($validated);

        return redirect()
            ->route('students.index')
            ->with('status', 'Aluno atualizado com sucesso.');
    }

    /**
     * Opções dos selects do cadastro, vindas das tabelas de domínio.
     *
     * @return array<string, Collection<int, mixed>>
     */
    private function formOptions(): array
    {
        return [
            'genders' => Gender::options(),
            'retirementStatuses' => RetirementStatus::options(),
            'maritalStatuses' => MaritalStatus::options(),
            'educationLevels' => EducationLevel::options(),
            'incomeRanges' => IncomeRange::options(),
        ];
    }
}
