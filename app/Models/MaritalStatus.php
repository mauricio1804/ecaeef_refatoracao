<?php

namespace App\Models;

use App\Models\Concerns\IsStudentLookup;
use Illuminate\Database\Eloquent\Model;

/**
 * Tabela de domínio do cadastro de alunos: Estado civil.
 */
class MaritalStatus extends Model
{
    use IsStudentLookup;

    protected $table = 'marital_statuses';
}
