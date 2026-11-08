<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sheet_id',
    'nome_comercial',
    'nome_cientifico',
    'dosagem',
    'posologia',
    'inicio',
])]
class MedicamentoContinuo extends Model
{
    use HasFactory;

    protected $table = 'medicamentos_continuos';

    protected function casts(): array
    {
        return [
            'inicio' => 'date',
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
