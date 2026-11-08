<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sheet_id',
    'tipo_do_exame',
    'data_exame',
    'resultados_principais',
])]
class ExameAdicional extends Model
{
    use HasFactory;

    protected $table = 'exames_adicionais';

    protected function casts(): array
    {
        return [
            'data_exame' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Sheet, $this>
     */
    public function sheet(): BelongsTo
    {
        return $this->belongsTo(Sheet::class);
    }
}
