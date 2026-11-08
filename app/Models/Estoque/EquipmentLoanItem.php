<?php

namespace App\Models\Estoque;

use App\Models\Estoque\Enums\EquipmentLoanItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['loan_id', 'equipment_id', 'quantity', 'returned_quantity', 'status'])]
class EquipmentLoanItem extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return ['status' => EquipmentLoanItemStatus::class];
    }

    /** @return BelongsTo<EquipmentLoan, $this> */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(EquipmentLoan::class, 'loan_id');
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        // Keeps old loans readable after the equipment is removed from the catalog.
        return $this->belongsTo(Equipment::class)->withTrashed();
    }
}
