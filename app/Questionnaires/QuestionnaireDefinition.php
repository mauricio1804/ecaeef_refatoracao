<?php

namespace App\Questionnaires;

/**
 * Fixed definition of a questionnaire form.
 *
 * Each field "name" is also the stable key stored in questionnaire_questions.key, so the
 * question text can be edited freely without detaching the answers already saved.
 */
abstract class QuestionnaireDefinition
{
    public const NAME = '';

    /**
     * @return array<int, array<string, mixed>>
     */
    abstract public static function fields(): array;

    /**
     * Validation rules for the whole form, indexed by field name.
     *
     * @return array<string, array<mixed>>
     */
    public static function rules(): array
    {
        return collect(static::fields())
            ->mapWithKeys(fn (array $field): array => [$field['name'] => static::fieldRules($field)])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<mixed>
     */
    protected static function fieldRules(array $field): array
    {
        return $field['rules'];
    }

    /**
     * Human readable names used in the validation messages.
     *
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return collect(static::fields())
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $field['question']])
            ->all();
    }

    /**
     * @return array<string, string> question text indexed by its stable key
     */
    public static function questions(): array
    {
        return collect(static::fields())
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $field['question']])
            ->all();
    }
}
