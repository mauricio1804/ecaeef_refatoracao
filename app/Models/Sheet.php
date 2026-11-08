<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(
    [
        'user_id',
        'student_id',
    ]
)]
class Sheet extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<DailyRecord, $this>
     */
    public function dailyRecords(): HasMany
    {
        return $this->hasMany(DailyRecord::class)->latest();
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderBy('start_at');
    }

    /**
     * @return HasMany<QuestionnaireResponse, $this>
     */
    public function questionnaireResponses(): HasMany
    {
        return $this->hasMany(QuestionnaireResponse::class);
    }

    /**
     * @return HasMany<MedicamentoContinuo, $this>
     */
    public function medicamentosContinuos(): HasMany
    {
        return $this->hasMany(MedicamentoContinuo::class);
    }

    /**
     * @return HasMany<ConsultaMedica, $this>
     */
    public function consultasMedicas(): HasMany
    {
        return $this->hasMany(ConsultaMedica::class);
    }

    /**
     * @return HasMany<ExameAdicional, $this>
     */
    public function examesAdicionais(): HasMany
    {
        return $this->hasMany(ExameAdicional::class);
    }

    /**
     * @return HasMany<TrainingProgram, $this>
     */
    public function trainingPrograms(): HasMany
    {
        return $this->hasMany(TrainingProgram::class);
    }
}
