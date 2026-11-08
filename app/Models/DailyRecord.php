<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// id bigint [primary key]
// sheet_id bigint
// pse integer
// systolic_pressure integer
// diastolic_pressure integer
// max_heart_rate integer
// resting_heart_rate integer
// comment text
// created_at timestamp
// updated_at timestamp
// deleted_at timestamp

#[Fillable([
    'sheet_id',
    'pse',
    'systolic_pressure',
    'diastolic_pressure',
    'max_heart_rate',
    'resting_heart_rate',
    'comment'
])]
class DailyRecord extends Model
{
    /**
     * Faixa da PSE (Percepção Subjetiva de Esforço). Padrão: escala de Borg CR-10 (0 a 10).
     * Para usar a escala de Borg original, troque para 6 e 20.
     */
    public const PSE_MIN = 0;

    public const PSE_MAX = 10;

    use HasFactory;

    /**
     * @return BelongsTo<Sheet, $this>
     */
    public function sheet(): BelongsTo
    {
        return $this->belongsTo(Sheet::class);
    }
}
