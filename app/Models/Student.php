<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(
    ['name', 'document_number', 'email', 'phone', 'date_birth', 'gender_id', 'occupation', 'is_active', 'retirement_status_id', 'marital_status_id', 'education_level_id', 'income_range_id', 'street', 'number', 'complement', 'neighborhood', 'city', 'zip_code', 'emergency_contact_name', 'emergency_contact_kinship', 'emergency_contact_phone']
)]
class Student extends Model
{
    /**
     * Same search used by the student list and by both exports (PDF and spreadsheet).
     *
     * @param  Builder<Student>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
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

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'date_birth' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relações usadas sempre que o cadastro completo do aluno é exibido ou exportado.
     */
    public const PROFILE_RELATIONS = ['gender', 'retirementStatus', 'maritalStatus', 'educationLevel', 'incomeRange'];

    /**
     * @return BelongsTo<Gender, $this>
     */
    public function gender(): BelongsTo
    {
        return $this->belongsTo(Gender::class);
    }

    /**
     * @return BelongsTo<RetirementStatus, $this>
     */
    public function retirementStatus(): BelongsTo
    {
        return $this->belongsTo(RetirementStatus::class);
    }

    /**
     * @return BelongsTo<MaritalStatus, $this>
     */
    public function maritalStatus(): BelongsTo
    {
        return $this->belongsTo(MaritalStatus::class);
    }

    /**
     * @return BelongsTo<EducationLevel, $this>
     */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    /**
     * Renda mensal da pessoa ou da família, em faixas de salários mínimos.
     *
     * @return BelongsTo<IncomeRange, $this>
     */
    public function incomeRange(): BelongsTo
    {
        return $this->belongsTo(IncomeRange::class);
    }

    public function isRetired(): bool
    {
        return $this->retirementStatus?->name === 'Sim';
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
