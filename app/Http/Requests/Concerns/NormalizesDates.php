<?php

namespace App\Http\Requests\Concerns;

use Carbon\Carbon;

/**
 * Forms receive dates in the Brazilian format (d/m/Y, or d/m/Y H:i with time) and the
 * validated data is handed to the controllers already converted to the database format.
 */
trait NormalizesDates
{
    public const DATE_FORMAT = 'd/m/Y';

    public const DATETIME_FORMAT = 'd/m/Y H:i';

    /**
     * Fields to convert, mapped to the format they are typed in.
     *
     * @return array<string, string>
     */
    abstract protected function dateFields(): array;

    /**
     * Rule that keeps a date from being earlier than the birth date of the student
     * whose sheet is in the route (falls back to 01/01/1900 when there is none).
     */
    protected function notBeforeStudentBirthRule(): string
    {
        $birthDate = $this->route('sheet')?->student?->date_birth;

        return 'after_or_equal:'.($birthDate ? $birthDate->format(self::DATE_FORMAT) : '01/01/1900');
    }

    /**
     * @param  array<int, string>  $fields
     * @return array<string, string>
     */
    protected function notBeforeStudentBirthMessages(array $fields): array
    {
        return collect($fields)
            ->mapWithKeys(fn (string $field): array => [
                "{$field}.after_or_equal" => 'O campo :attribute não pode ser anterior à data de nascimento do aluno.',
            ])
            ->all();
    }

    /**
     * @return mixed
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated();

        foreach ($this->dateFields() as $field => $format) {
            if (! empty($validated[$field])) {
                $date = Carbon::createFromFormat('!'.$format, $validated[$field]);

                $validated[$field] = $format === self::DATE_FORMAT
                    ? $date->toDateString()
                    : $date->toDateTimeString();
            }
        }

        return data_get($validated, $key, $default);
    }
}
