<?php

namespace App\Questionnaires;

class AvaliacaoFuncionalQuestionnaire extends QuestionnaireDefinition
{
    public const NAME = 'Avaliação Funcional';

    protected static function fieldRules(array $field): array
    {
        return $field['required'] ? ['required', ...$field['rules']] : $field['rules'];
    }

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
            [
                'title' => 'Hemodinâmica',
                'fields' => [
                    ['name' => 'pressaoArterialPAS', 'question' => 'PAS (Pressão Arterial Sistólica)', 'label' => 'PAS', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:40,300', 'gt:pressaoArterialPAD']],
                    ['name' => 'pressaoArterialPAD', 'question' => 'PAD (Pressão Arterial Diastólica)', 'label' => 'PAD', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:20,200']],
                    ['name' => 'freqCardiacaMedia', 'question' => 'Frequência Cardíaca Média', 'label' => 'Frequência Cardíaca Média', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'saturacaoO2', 'question' => 'Saturação O2', 'label' => 'Saturação O2 (%)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:50,100']],
                ],
            ],
            [
                'title' => 'Capacidade Vital',
                'fields' => [
                    ['name' => 'capacidadeVital1', 'question' => 'Valor 1', 'label' => 'Valor 1', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'min:0', 'max:10000']],
                    ['name' => 'capacidadeVital2', 'question' => 'Valor 2', 'label' => 'Valor 2', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'min:0', 'max:10000']],
                    ['name' => 'capacidadeVital3', 'question' => 'Valor 3', 'label' => 'Valor 3', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'min:0', 'max:10000']],
                ],
            ],
            [
                'title' => 'Antropometria',
                'fields' => [
                    ['name' => 'massaCorporal', 'question' => 'Massa Corporal (kg)', 'label' => 'Massa Corporal (kg)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:20,400']],
                    ['name' => 'estaturaCm', 'question' => 'Estatura (cm)', 'label' => 'Estatura (cm)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:50,250']],
                    ['name' => 'circunferenciaCintura', 'question' => 'Circunferência da cintura (cm)', 'label' => 'Circunferência da cintura (cm)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'circunferenciaPescoco', 'question' => 'Circunferência do pescoço (cm)', 'label' => 'Circunferência do pescoço (cm)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:15,80']],
                ],
            ],
            [
                'title' => 'Bioimpedância',
                'fields' => [
                    ['name' => 'massaMagra', 'question' => 'Massa magra (%)', 'label' => 'Massa magra (%)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,100']],
                    ['name' => 'gordura', 'question' => 'Gordura (%)', 'label' => 'Gordura (%)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,100']],
                    ['name' => 'h2o', 'question' => 'H2O (%)', 'label' => 'H2O (%)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,100']],
                    ['name' => 'tmb', 'question' => 'TMB (kcal)', 'label' => 'TMB (kcal)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:500,5000']],
                ],
            ],
            [
                'title' => 'Flexibilidade',
                'fields' => [
                    ['name' => 'sentarEAlcancarMaior', 'question' => 'Sentar-e-alcançar (cm): Maior valor', 'label' => 'Sentar-e-alcançar (cm): Maior valor', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:-100,100']],
                    ['name' => 'ombroDireito', 'question' => 'Ombro direito (cm)', 'label' => 'Ombro direito (cm)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:-100,100']],
                    ['name' => 'ombroEsquerdo', 'question' => 'Ombro esquerdo (cm)', 'label' => 'Ombro esquerdo (cm)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:-100,100']],
                ],
            ],
            [
                'title' => 'Equilíbrio',
                'fields' => [
                    ['name' => 'apoioUnipodalDireita', 'question' => 'Apoio unipodal Direita (seg)', 'label' => 'Apoio unipodal Direita (seg)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,600']],
                    ['name' => 'apoioUnipodalEsquerda', 'question' => 'Apoio unipodal Esquerda (seg)', 'label' => 'Apoio unipodal Esquerda (seg)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,600']],
                    ['name' => 'alcanceFuncional', 'question' => 'Alcance funcional (cm)', 'label' => 'Alcance funcional (cm)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,100']],
                ],
            ],
            [
                'title' => 'Força e resistência',
                'fields' => [
                    ['name' => 'pressaoManualDireita', 'question' => 'Preensão manual Direita (kg)', 'label' => 'Preensão manual Direita (kg)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,150']],
                    ['name' => 'pressaoManualEsquerda', 'question' => 'Preensão manual Esquerda (kg)', 'label' => 'Preensão manual Esquerda (kg)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,150']],
                ],
            ],
            [
                'title' => 'Sentar-levantar cadeira',
                'fields' => [
                    ['name' => 'sentarLevantarCadeiraRep', 'question' => 'Rep', 'label' => 'Rep', 'type' => 'number', 'required' => true, 'rules' => ['integer', 'between:0,100']],
                    ['name' => 'sentarLevantarCadeiraFCMax', 'question' => 'FCmáx', 'label' => 'FCmáx', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                ],
            ],
            [
                'title' => 'Resistência Aeróbica',
                'fields' => [
                    ['name' => 'distanciaTeste6Min', 'question' => 'Distância teste de 6 min (m)', 'label' => 'Distância teste de 6 min (m)', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:0,1500']],
                    ['name' => 'pedometroTeste6Min', 'question' => 'Pedômetro teste de 6 min', 'label' => 'Pedômetro teste de 6 min', 'type' => 'number', 'required' => true, 'rules' => ['integer', 'between:0,5000']],
                ],
            ],
            [
                'title' => 'FC teste de 6 minutos',
                'fields' => [
                    ['name' => 'fcTeste6Min1', 'question' => 'FC teste de 6 minutos - Minuto 1', 'label' => 'Minuto 1', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcTeste6Min2', 'question' => 'FC teste de 6 minutos - Minuto 2', 'label' => 'Minuto 2', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcTeste6Min3', 'question' => 'FC teste de 6 minutos - Minuto 3', 'label' => 'Minuto 3', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcTeste6Min4', 'question' => 'FC teste de 6 minutos - Minuto 4', 'label' => 'Minuto 4', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcTeste6Min5', 'question' => 'FC teste de 6 minutos - Minuto 5', 'label' => 'Minuto 5', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcTeste6Min6', 'question' => 'FC teste de 6 minutos - Minuto 6', 'label' => 'Minuto 6', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                ],
            ],
            [
                'title' => 'FC Recuperação',
                'fields' => [
                    ['name' => 'fcRecuperacaoUmMin', 'question' => 'FC Recuperação - Minuto 1', 'label' => 'Minuto 1', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcRecuperacaoTresMin', 'question' => 'FC Recuperação - Minuto 5 (fcRecuperacaoTresMin)', 'label' => 'Minuto 5', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                    ['name' => 'fcRecuperacaoCincoMin', 'question' => 'FC Recuperação - Minuto 10 (fcRecuperacaoCincoMin)', 'label' => 'Minuto 10', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:30,250']],
                ],
            ],
            [
                'title' => 'PAS Teste 6 minutos (mmHg)',
                'fields' => [
                    ['name' => 'pasTesteUmMin', 'question' => 'PAS Teste 6 minutos (mmHg) - Minuto 1', 'label' => 'Minuto 1', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:40,300', 'gt:padTesteUmMin']],
                    ['name' => 'pasTesteCincoMin', 'question' => 'PAS Teste 6 minutos (mmHg) - Minuto 5', 'label' => 'Minuto 5', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:40,300', 'gt:padTesteCincoMin']],
                    ['name' => 'pasTesteDezMin', 'question' => 'PAS Teste 6 minutos (mmHg) - Minuto 10', 'label' => 'Minuto 10', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:40,300', 'gt:padTesteDezMin']],
                ],
            ],
            [
                'title' => 'PAD Teste 6 minutos (mmHg)',
                'fields' => [
                    ['name' => 'padTesteUmMin', 'question' => 'PAD Teste 6 minutos (mmHg) - Minuto 1', 'label' => 'Minuto 1', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:20,200']],
                    ['name' => 'padTesteCincoMin', 'question' => 'PAD Teste 6 minutos (mmHg) - Minuto 5', 'label' => 'Minuto 5', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:20,200']],
                    ['name' => 'padTesteDezMin', 'question' => 'PAD Teste 6 minutos (mmHg) - Minuto 10', 'label' => 'Minuto 10', 'type' => 'number', 'required' => true, 'rules' => ['numeric', 'between:20,200']],
                ],
            ],
            [
                'title' => 'Testes Extras',
                'fields' => [
                    ['name' => 'testeExtra1', 'question' => 'Teste extra 1 / Resposta teste extra 1', 'label' => 'Teste extra 1 / Resposta teste extra 1', 'type' => 'text', 'required' => false, 'rules' => ['nullable', 'string', 'max:255']],
                    ['name' => 'testeExtra2', 'question' => 'Teste extra 2 / Resposta teste extra 2', 'label' => 'Teste extra 2 / Resposta teste extra 2', 'type' => 'text', 'required' => false, 'rules' => ['nullable', 'string', 'max:255']],
                    ['name' => 'testeExtra3', 'question' => 'Teste extra 3 / Resposta teste extra 3', 'label' => 'Teste extra 3 / Resposta teste extra 3', 'type' => 'text', 'required' => false, 'rules' => ['nullable', 'string', 'max:255']],
                    ['name' => 'testeExtra4', 'question' => 'Teste extra 4 / Resposta teste extra 4', 'label' => 'Teste extra 4 / Resposta teste extra 4', 'type' => 'text', 'required' => false, 'rules' => ['nullable', 'string', 'max:255']],
                ],
            ],
        ];
    }
}
