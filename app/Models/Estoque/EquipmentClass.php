<?php

namespace App\Models\Estoque;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name'])]
class EquipmentClass extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'classes';

    /** @return HasMany<ClassEquipmentAllocation, $this> */
    public function equipmentAllocations(): HasMany
    {
        return $this->hasMany(ClassEquipmentAllocation::class, 'class_id');
    }

    /** @return BelongsToMany<Equipment, $this> */
    public function equipments(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class, 'class_equipment_allocations', 'class_id', 'equipment_id')
            ->withPivot(['id', 'quantity', 'deleted_at'])
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }
}
