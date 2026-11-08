<?php

namespace App\Models\Estoque;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['class_id', 'equipment_id', 'quantity'])]
class ClassEquipmentAllocation extends Model
{
    use HasFactory, SoftDeletes;

    /** @return BelongsTo<EquipmentClass, $this> */
    public function equipmentClass(): BelongsTo
    {
        return $this->belongsTo(EquipmentClass::class, 'class_id');
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
