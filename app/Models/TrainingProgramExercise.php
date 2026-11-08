<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'training_program_id',
    'exercise_id',
    'series',
    'intensity',
    'repetition_number',
    'time_interval',
])]
class TrainingProgramExercise extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'training_programs_exercises';

    /**
     * @return BelongsTo<TrainingProgram, $this>
     */
    public function trainingProgram(): BelongsTo
    {
        return $this->belongsTo(TrainingProgram::class);
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
