<?php

namespace App\Models;

use App\Models\Concerns\IsStudentLookup;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabela de domínio do cadastro de alunos: Situação de aposentadoria.
 */
class RetirementStatus extends Model
{
    use IsStudentLookup;

    protected $table = 'retirement_statuses';
}
