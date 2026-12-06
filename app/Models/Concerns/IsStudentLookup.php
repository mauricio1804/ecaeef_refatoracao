<?php

namespace App\Models\Concerns;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comportamento comum das tabelas de domínio ligadas ao aluno
 * (sexo, aposentadoria, estado civil, escolaridade e renda mensal).
 */
trait IsStudentLookup
{
    public function initializeIsStudentLookup(): void
    {
        $this->mergeFillable(['name', 'sort_order']);
    }

    /**
     * @return HasMany<Student, $this>
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class, $this->getForeignKey());
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Opções para os selects do formulário, na ordem de exibição.
     *
     * @return Collection<int, static>
     */
    public static function options(): Collection
    {
        return static::query()->ordered()->get(['id', 'name']);
    }

    /**
     * Id da opção pelo nome (usado em testes e seeders).
     */
    public static function idFor(string $name): int
    {
        return (int) static::query()->where('name', $name)->value('id');
    }
}
