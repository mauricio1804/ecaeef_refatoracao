<?php

namespace App\Models;

use App\Models\Concerns\IsStudentLookup;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabela de domínio do cadastro de alunos: Renda mensal (pessoa ou família).
 */
class IncomeRange extends Model
{
    use IsStudentLookup;

    protected $table = 'income_ranges';
}
