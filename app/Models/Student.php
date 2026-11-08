<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(
    ['name', 'document_number', 'email', 'phone', 'date_birth', 'gender', 'occupation', 'is_active', 'is_retired', 'marital_status', 'education_level', 'social_class', 'street', 'number', 'neighborhood', 'city', 'zip_code', 'emergency_contact_name', 'emergency_contact_kinship', 'emergency_contact_phone']
)]
class Student extends Model
{
    /**
     * Same search used by the student list and by both exports (PDF and spreadsheet).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Student>  $query
     */
    public function scopeSearch(\Illuminate\Database\Eloquent\Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $query->where(fn ($query) => $query
            ->where('name', 'like', "%{$term}%")
            ->orWhere('document_number', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%"));
    }

    use HasFactory, SoftDeletes;

    public const GENDERS = ['Feminino', 'Masculino', 'Outro', 'Prefiro não informar'];

    public const MARITAL_STATUSES = ['Solteiro(a)', 'Casado(a)', 'Divorciado(a)', 'Viúvo(a)', 'União estável'];

    public const EDUCATION_LEVELS = [
        'Fundamental incompleto',
        'Fundamental completo',
        'Médio incompleto',
        'Médio completo',
        'Técnico',
        'Superior incompleto',
        'Superior completo',
        'Pós-graduação',
    ];

    /**
     * Renda mensal da pessoa ou da família, em salários mínimos (gravada na coluna social_class).
     */
    public const INCOME_RANGES = [
        'Até 1 salário mínimo',
        'De 1 a 2 salários mínimos',
        'De 2 a 4 salários mínimos',
        'De 4 a 10 salários mínimos',
        'De 10 a 20 salários mínimos',
        'Acima de 20 salários mínimos',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_birth' => 'date',
            'is_active' => 'boolean',
            'is_retired' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Sheet, $this>
     */
    public function sheets(): HasMany
    {
        return $this->hasMany(Sheet::class);
    }

    /**
     * Get the sheet that defines the student's current teacher assignment.
     *
     * @return HasOne<Sheet, $this>
     */
    public function assignedSheet(): HasOne
    {
        return $this->hasOne(Sheet::class)->oldestOfMany();
    }
}
