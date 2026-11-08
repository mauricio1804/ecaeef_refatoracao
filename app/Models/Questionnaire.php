<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
class Questionnaire extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @return HasMany<QuestionnaireQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuestionnaireQuestion::class);
    }
}
