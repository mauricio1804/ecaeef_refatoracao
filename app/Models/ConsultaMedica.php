<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sheet_id',
    'especialidade',
    'data_aproximada',
    'motivo',
])]
class ConsultaMedica extends Model
{
    use HasFactory;

    protected $table = 'consultas_medicas';

    protected function casts(): array
    {
        return [
            'data_aproximada' => 'date',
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
