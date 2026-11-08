<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['questionnaire_id', 'key', 'question'])]
class QuestionnaireQuestion extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Create or update the questions of a questionnaire, matching them by their stable key.
     *
     * Questions saved before keys existed are matched once by their text and receive the key,
     * so the answers already linked to them are kept.
     *
     * @param  array<string, string>  $questions  question text indexed by key
     */
    public static function syncForQuestionnaire(Questionnaire $questionnaire, array $questions): void
    {
        foreach ($questions as $key => $text) {
            $question = static::query()
                ->where('questionnaire_id', $questionnaire->id)
                ->where('key', $key)
                ->first()
                ?? static::query()
                    ->where('questionnaire_id', $questionnaire->id)
                    ->whereNull('key')
                    ->where('question', $text)
                    ->orderBy('id')
                    ->first()
                ?? new static(['questionnaire_id' => $questionnaire->id]);

            $question->fill(['key' => $key, 'question' => $text])->save();
        }
    }

    /**
     * @return BelongsTo<Questionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    /**
     * @return HasMany<QuestionnaireResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(QuestionnaireResponse::class, 'question_id');
    }
}
