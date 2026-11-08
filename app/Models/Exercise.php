<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
])]
class Exercise extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * @return HasMany<TrainingProgramExercise, $this>
     */
    public function trainingProgramExercises(): HasMany
    {
        return $this->hasMany(TrainingProgramExercise::class);
    }
}
