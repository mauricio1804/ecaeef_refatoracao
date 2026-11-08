<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'url'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var array<string, string>
     */
    public const EVENTS = [
        'created' => 'Criação',
        'updated' => 'Alteração',
        'deleted' => 'Exclusão',
    ];

    /**
     * @var array<class-string, string>
     */
    public const MODEL_LABELS = [
        Student::class => 'Aluno',
        Sheet::class => 'Ficha',
        DailyRecord::class => 'Avaliação diária',
        QuestionnaireResponse::class => 'Resposta de questionário',
        MedicamentoContinuo::class => 'Medicamento contínuo',
        ConsultaMedica::class => 'Consulta médica',
        ExameAdicional::class => 'Exame adicional',
        TrainingProgram::class => 'Treinamento',
        Appointment::class => 'Atendimento',
        User::class => 'Usuário',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScopes();
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    public function modelLabel(): string
    {
        return self::MODEL_LABELS[$this->auditable_type] ?? class_basename($this->auditable_type);
    }
}
