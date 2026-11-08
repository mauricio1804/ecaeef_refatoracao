<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStudentTeacherRequest;
use App\Models\Sheet;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Display the student and teacher assignments.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $students = Student::query()
            ->with('assignedSheet.user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('document_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(8)
            ->withQueryString();

        $teachers = User::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('pages.settings.admin', compact('students', 'teachers', 'search'));
    }

    /**
     * Change the teacher assigned to a student.
     */
    public function updateTeacher(
        UpdateStudentTeacherRequest $request,
        Student $student,
    ): RedirectResponse {
        $teacherId = $request->integer('teacher_id');

        $sheet = Sheet::query()->firstOrNew(['student_id' => $student->id]);
        $sheet->user_id = $teacherId;
        $sheet->save();

        return redirect()
            ->route('admin.index', $request->only(['search', 'page']))
            ->with('status', "Professor de {$student->name} alterado com sucesso.");
    }
}
