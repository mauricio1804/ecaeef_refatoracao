<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceFilterRequest;
use App\Http\Requests\StoreSheetRequest;
use App\Models\Appointment;
use App\Models\Sheet;
use App\Support\AttendanceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SheetController extends Controller
{
    public function index(AttendanceFilterRequest $request, Sheet $sheet): View
    {
        $validated = $request->validated();
        $tab = $validated['tab'] ?? 'daily-records';

        $sheet->load([
            'student',
            'dailyRecords',
            'trainingPrograms' => fn ($query) => $query
                ->with(['trainingProgramExercises.exercise'])
                ->orderByDesc('started_at')
                ->orderByDesc('id'),
        ]);

        $attendance = AttendanceReport::forSheet($sheet, $validated['from'] ?? null, $validated['to'] ?? null);

        return view('sheet', [
            'sheet' => $sheet,
            'tab' => $tab,
            'attendance' => $attendance,
            'statuses' => Appointment::statuses(),
            'categories' => Appointment::categories(),
        ]);
    }

    public function store(StoreSheetRequest $request): RedirectResponse
    {
        $sheet = Sheet::query()->firstOrCreate(
            ['student_id' => $request->integer('student_id')],
            ['user_id' => $request->user()->id],
        );

        $redirect = redirect()->route('sheets.index', $sheet);

        return $sheet->wasRecentlyCreated
            ? $redirect->with('status', 'Ficha criada com sucesso.')
            : $redirect;
    }
}
