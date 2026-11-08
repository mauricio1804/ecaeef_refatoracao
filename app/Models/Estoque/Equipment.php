<?php

namespace App\Models\Estoque;

use App\Models\Estoque\Enums\EquipmentLoanItemStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'description', 'asset_number', 'stock_quantity'])]
class Equipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'equipments';

    public function getAvailableQuantityAttribute(): int
    {
        return max(
            0,
            $this->stock_quantity
                - ($this->loaned_quantity ?? 0)
                + ($this->returned_loan_quantity ?? 0)
                - ($this->allocated_quantity ?? 0),
        );
    }

    /**
     * Units currently out of the shelf: loaned and not yet returned (or lost) plus those allocated to classes.
     * The stock can never be set below this number.
     */
    public function unitsInUse(): int
    {
        $unavailableStatuses = [
            EquipmentLoanItemStatus::Loaned->value,
            EquipmentLoanItemStatus::PartiallyReturned->value,
            EquipmentLoanItemStatus::Lost->value,
        ];

        $loaned = (int) $this->loanItems()
            ->whereIn('status', $unavailableStatuses)
            ->sum(DB::raw('quantity - returned_quantity'));

        return $loaned + (int) $this->classAllocations()->sum('quantity');
    }

    /**
     * Units on loans that are still open (not returned yet). Equipment with these cannot be removed.
     */
    public function unitsOnOpenLoans(): int
    {
        return (int) $this->loanItems()
            ->whereIn('status', [EquipmentLoanItemStatus::Loaned->value, EquipmentLoanItemStatus::PartiallyReturned->value])
            ->sum(DB::raw('quantity - returned_quantity'));
    }

    /** @param Builder<Equipment> $query */
    public function scopeWithAvailability(Builder $query): void
    {
        $unavailableStatuses = [
            EquipmentLoanItemStatus::Loaned->value,
            EquipmentLoanItemStatus::PartiallyReturned->value,
            EquipmentLoanItemStatus::Lost->value,
        ];

        $query
            ->withSum([
                'loanItems as loaned_quantity' => fn ($query) => $query->whereIn('status', $unavailableStatuses),
            ], 'quantity')
            ->withSum([
                'loanItems as returned_loan_quantity' => fn ($query) => $query->whereIn('status', $unavailableStatuses),
            ], 'returned_quantity')
            ->withSum('classAllocations as allocated_quantity', 'quantity');
    }

    /** @return HasMany<EquipmentLoanItem, $this> */
    public function loanItems(): HasMany
    {
        return $this->hasMany(EquipmentLoanItem::class);
    }

    /** @return HasMany<ClassEquipmentAllocation, $this> */
    public function classAllocations(): HasMany
    {
        return $this->hasMany(ClassEquipmentAllocation::class);
    }

    /** @return BelongsToMany<EquipmentClass, $this> */
    public function equipmentClasses(): BelongsToMany
    {
        return $this->belongsToMany(EquipmentClass::class, 'class_equipment_allocations', 'equipment_id', 'class_id')
            ->withPivot(['id', 'quantity', 'deleted_at'])
            ->wherePivotNull('deleted_at')
            ->withTimestamps();
    }
}
