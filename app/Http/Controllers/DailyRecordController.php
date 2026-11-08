<?php

namespace App\Http\Controllers;

use App\Http\Requests\DailyRecordRequest;
use App\Models\DailyRecord;
use App\Models\Sheet;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;


class DailyRecordController extends Controller
{
    public function index(Sheet $sheet): View
    {
        return view('dailyRecord', compact('sheet'));
    }

    public function create(Sheet $sheet): View
    {
        return view('dailyRecords.create', compact('sheet'));
    }

    public function store(DailyRecordRequest $request, Sheet $sheet): RedirectResponse
    {
        $validated = $request->validated();

        $validated['sheet_id'] = $sheet->getKey();

        DailyRecord::create($validated);

        return redirect()
            ->route('sheets.index', $sheet)
            ->with('status', 'Avaliação diária cadastrada com sucesso.');
    }

    public function edit(Sheet $sheet, DailyRecord $dailyRecord): View
    {
        if ($dailyRecord->sheet_id !== $sheet->getKey()) {
            abort(404);
        }

        return view('dailyRecords.edit', compact('sheet', 'dailyRecord'));
    }

    public function update(DailyRecordRequest $request, Sheet $sheet, DailyRecord $dailyRecord): RedirectResponse
    {
        $validated = $request->validated();

        // ensure the record belongs to the sheet
        if ($dailyRecord->sheet_id !== $sheet->getKey()) {
            abort(404);
        }

        $dailyRecord->update($validated);

        return redirect()
            ->route('sheets.index', $sheet)
            ->with('status', 'Avaliação diária atualizada com sucesso.');
    }

    public function destroy(Sheet $sheet, DailyRecord $dailyRecord): RedirectResponse
    {
        if ($dailyRecord->sheet_id !== $sheet->getKey()) {
            abort(404);
        }

        $dailyRecord->delete();

        return redirect()
            ->route('sheets.index', $sheet)
            ->with('status', 'Avaliação diária removida.');
    }
}
