<?php

namespace App\Models;

use App\Models\Concerns\IsStudentLookup;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabela de domínio do cadastro de alunos: Escolaridade.
 */
class EducationLevel extends Model
{
    use IsStudentLookup;

    protected $table = 'education_levels';
}
