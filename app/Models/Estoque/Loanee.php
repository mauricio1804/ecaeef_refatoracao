<?php

namespace App\Models\Estoque;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'cpf', 'phone'])]
class Loanee extends Model
{
    use HasFactory, SoftDeletes;

    /** @return HasMany<EquipmentLoan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class);
    }
}
