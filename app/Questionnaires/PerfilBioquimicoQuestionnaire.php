<?php

namespace App\Questionnaires;

class PerfilBioquimicoQuestionnaire extends QuestionnaireDefinition
{
    public const NAME = 'Perfil Bioquímico';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function fields(): array
    {
        return collect(static::sections())->flatMap(fn (array $section): array => $section['fields'])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function sections(): array
    {
        return [
            self::section('Glicemia', 'glicemia'),
            self::section('Insulina', 'insulina'),
            self::section('Creatinina', 'creatinina'),
            self::section('CT (Colesterol Total)', 'ct'),
            self::section('HDL', 'hdl'),
            self::section('LDL', 'ldl'),
            self::section('TG (Triglicerídeos)', 'tg'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function section(string $title, string $prefix): array
    {
        return [
            'title' => $title,
            'fields' => [
                [
                    'name' => "{$prefix}DataUm",
                    'question' => "{$title} - Data 1",
                    'label' => 'Data 1',
                    'type' => 'date-text',
                    'rules' => ['nullable', "required_with:{$prefix}ValorUm", ...self::dateRules()],
                ],
                [
                    'name' => "{$prefix}ValorUm",
                    'question' => "{$title} - Valor 1",
                    'label' => 'Valor 1',
                    'type' => 'text',
                    'rules' => ['nullable', "required_with:{$prefix}DataUm", ...self::valueRules()],
                ],
                [
                    'name' => "{$prefix}DataDois",
                    'question' => "{$title} - Data 2",
                    'label' => 'Data 2',
                    'type' => 'date-text',
                    'rules' => ['nullable', "required_with:{$prefix}ValorDois", ...self::dateRules(), "after_or_equal:{$prefix}DataUm"],
                ],
                [
                    'name' => "{$prefix}ValorDois",
                    'question' => "{$title} - Valor 2",
                    'label' => 'Valor 2',
                    'type' => 'text',
                    'rules' => ['nullable', "required_with:{$prefix}DataDois", ...self::valueRules()],
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function dateRules(): array
    {
        return ['date_format:d/m/Y', 'after:01/01/1900', 'before_or_equal:today'];
    }

    /**
     * Lab results are positive numbers (comma or dot as decimal separator), e.g. "95" or "1,25".
     *
     * @return array<int, string>
     */
    private static function valueRules(): array
    {
        return ['string', 'max:50', 'regex:/^\d{1,5}([.,]\d{1,3})?$/'];
    }
}
