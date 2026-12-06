<?php

namespace App\Models;

use App\Models\Concerns\IsStudentLookup;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabela de domínio do cadastro de alunos: Sexo.
 */
class Gender extends Model
{
    use IsStudentLookup;

    protected $table = 'genders';
}
