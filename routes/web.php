<?php

use App\Http\Controllers\AnamneseController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AvaliacaoFuncionalController;
use App\Http\Controllers\ConsultasMedicasController;
use App\Http\Controllers\DailyRecordController;
use App\Http\Controllers\Estoque\EquipmentController;
use App\Http\Controllers\Estoque\EquipmentLoanController;
use App\Http\Controllers\ExamesAdicionaisController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MedicamentosContinuosController;
use App\Http\Controllers\PerfilBioquimicoController;
use App\Http\Controllers\SheetController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TreinamentoController;
use App\Http\Controllers\WaitingListController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::middleware(['auth'])->group(function () {
    Route::view('/', 'dashboard')->name('home');

    Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('appointments/{appointment}/occurrences/{date}', [AppointmentController::class, 'updateOccurrenceStatus'])
        ->where('date', '\\d{4}-\\d{2}-\\d{2}')
        ->name('appointments.occurrences.update');
    Route::delete('appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    Route::get('equipments', [EquipmentController::class, 'index'])->name('equipments.index');
    Route::get('equipments/create', [EquipmentController::class, 'create'])->name('equipments.create');
    Route::post('equipments', [EquipmentController::class, 'store'])->name('equipments.store');
    Route::get('equipments/{equipment}/edit', [EquipmentController::class, 'edit'])->name('equipments.edit');
    Route::put('equipments/{equipment}', [EquipmentController::class, 'update'])->name('equipments.update');
    Route::delete('equipments/{equipment}', [EquipmentController::class, 'destroy'])->name('equipments.destroy');
    Route::get('equipment-loans', [EquipmentLoanController::class, 'index'])->name('equipmentLoans.index');
    Route::get('equipment-loans/create', [EquipmentLoanController::class, 'create'])->name('equipmentLoans.create');
    Route::post('equipment-loans', [EquipmentLoanController::class, 'store'])->name('equipmentLoans.store');
    Route::patch('equipment-loans/{equipmentLoan}/return', [EquipmentLoanController::class, 'confirmReturn'])
        ->name('equipmentLoans.return');

    Route::get('students', [StudentController::class, 'index'])->name('students.index');
    Route::get('students/pdf', [ExportController::class, 'students'])->name('students.pdf');
    Route::get('students/spreadsheet', [ExportController::class, 'studentsSpreadsheet'])->name('students.spreadsheet');
    Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('students', [StudentController::class, 'store'])->name('students.store');
    Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
    Route::delete('students/deactivate', [StudentController::class, 'deactivate'])->name('students.deactivate');

    Route::post('waiting-lists/contact-via-whatsapp', [WaitingListController::class, 'contactViaWhatsApp'])
        ->name('waitingLists.contactViaWhatsApp');
    Route::patch('waiting-lists/contacted', [WaitingListController::class, 'markSelectedAsContacted'])
        ->name('waitingLists.markSelectedAsContacted');
    Route::resource('waiting-lists', WaitingListController::class)
        ->except('show')
        ->names('waitingLists');

    Route::post('sheets', [SheetController::class, 'store'])->name('sheets.store');

    // Dados de saúde do aluno: somente o professor responsável pela ficha ou um administrador.
    Route::middleware('can:view,sheet')->group(function () {
        Route::get('sheets/{sheet}', [SheetController::class, 'index'])->name('sheets.index');
        Route::get('sheets/{sheet}/attendance/pdf', [ExportController::class, 'attendance'])->name('sheets.attendance.pdf');

        Route::get('/sheets/{sheet}/daily-records/', [DailyRecordController::class, 'index'])->name('dailyRecords.index');
        Route::get('/sheets/{sheet}/daily-records/create', [DailyRecordController::class, 'create'])->name('dailyRecords.create');
        Route::post('/sheets/{sheet}/daily-records', [DailyRecordController::class, 'store'])->name('dailyRecords.store');
        Route::get('/sheets/{sheet}/daily-records/{dailyRecord}/edit', [DailyRecordController::class, 'edit'])->name('dailyRecords.edit');
        Route::put('/sheets/{sheet}/daily-records/{dailyRecord}', [DailyRecordController::class, 'update'])->name('dailyRecords.update');
        Route::delete('/sheets/{sheet}/daily-records/{dailyRecord}', [DailyRecordController::class, 'destroy'])->name('dailyRecords.destroy');

        Route::get('/sheets/{sheet}/treinamentos', [TreinamentoController::class, 'index'])->name('treinamentos.index');
        Route::get('/sheets/{sheet}/treinamentos/create', [TreinamentoController::class, 'create'])->name('treinamentos.create');
        Route::post('/sheets/{sheet}/treinamentos', [TreinamentoController::class, 'store'])->name('treinamentos.store');
        Route::get('/sheets/{sheet}/treinamentos/{treinamento}/edit', [TreinamentoController::class, 'edit'])->name('treinamentos.edit');
        Route::put('/sheets/{sheet}/treinamentos/{treinamento}', [TreinamentoController::class, 'update'])->name('treinamentos.update');
        Route::delete('/sheets/{sheet}/treinamentos/{treinamento}', [TreinamentoController::class, 'destroy'])->name('treinamentos.destroy');

        Route::get('/sheets/{sheet}/assessments', [AnamneseController::class, 'index'])->name('assessments.index');
        Route::get('/sheets/{sheet}/assessments/{questionnaire}', [AnamneseController::class, 'show'])->name('assessments.show');
        Route::post('/sheets/{sheet}/assessments/{questionnaire}', [AnamneseController::class, 'store'])->name('assessments.store');
        Route::get('/sheets/{sheet}/assessments/{questionnaire}/pdf', [ExportController::class, 'questionnaire'])->name('assessments.pdf');

        Route::get('/sheets/{sheet}/avaliacao-funcional/{questionnaire}', [AvaliacaoFuncionalController::class, 'show'])->name('avaliacao-funcional.show');
        Route::post('/sheets/{sheet}/avaliacao-funcional/{questionnaire}', [AvaliacaoFuncionalController::class, 'store'])->name('avaliacao-funcional.store');

        Route::get('/sheets/{sheet}/perfil-bioquimico/{questionnaire}', [PerfilBioquimicoController::class, 'show'])->name('perfil-bioquimico.show');
        Route::post('/sheets/{sheet}/perfil-bioquimico/{questionnaire}', [PerfilBioquimicoController::class, 'store'])->name('perfil-bioquimico.store');

        Route::get('/sheets/{sheet}/medicamentos-continuos', [MedicamentosContinuosController::class, 'index'])->name('medicamentosContinuos.index');
        Route::post('/sheets/{sheet}/medicamentos-continuos', [MedicamentosContinuosController::class, 'store'])->name('medicamentosContinuos.store');
        Route::get('/sheets/{sheet}/medicamentos-continuos/{medicamento}/edit', [MedicamentosContinuosController::class, 'edit'])->name('medicamentosContinuos.edit');
        Route::put('/sheets/{sheet}/medicamentos-continuos/{medicamento}', [MedicamentosContinuosController::class, 'update'])->name('medicamentosContinuos.update');

        Route::get('/sheets/{sheet}/consultas-medicas', [ConsultasMedicasController::class, 'index'])->name('consultasMedicas.index');
        Route::post('/sheets/{sheet}/consultas-medicas', [ConsultasMedicasController::class, 'store'])->name('consultasMedicas.store');
        Route::get('/sheets/{sheet}/consultas-medicas/{consulta}/edit', [ConsultasMedicasController::class, 'edit'])->name('consultasMedicas.edit');
        Route::put('/sheets/{sheet}/consultas-medicas/{consulta}', [ConsultasMedicasController::class, 'update'])->name('consultasMedicas.update');

        Route::get('/sheets/{sheet}/exames-adicionais', [ExamesAdicionaisController::class, 'index'])->name('examesAdicionais.index');
        Route::post('/sheets/{sheet}/exames-adicionais', [ExamesAdicionaisController::class, 'store'])->name('examesAdicionais.store');
        Route::get('/sheets/{sheet}/exames-adicionais/{exame}/edit', [ExamesAdicionaisController::class, 'edit'])->name('examesAdicionais.edit');
        Route::put('/sheets/{sheet}/exames-adicionais/{exame}', [ExamesAdicionaisController::class, 'update'])->name('examesAdicionais.update');
    });

    Route::redirect('settings', 'settings/profile');
    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');

    Route::middleware('can:admin')->group(function () {
        Route::get('settings/teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::post('settings/teachers', [TeacherController::class, 'store'])->name('teachers.store');
        Route::patch('settings/teachers/{user}/role', [TeacherController::class, 'updateRole'])->name('teachers.role.update');
        Route::patch('settings/teachers/{user}/deactivate', [TeacherController::class, 'deactivate'])->name('teachers.deactivate');
        Route::patch('settings/teachers/{user}/activate', [TeacherController::class, 'activate'])->name('teachers.activate');
        Route::get('settings/admin', [AdminController::class, 'index'])->name('admin.index');
        Route::patch('settings/admin/students/{student}/teacher', [AdminController::class, 'updateTeacher'])
            ->name('admin.students.teacher.update');
        Route::get('settings/audit', [AuditLogController::class, 'index'])->name('audit.index');
    });
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                    && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('security.edit');
});
