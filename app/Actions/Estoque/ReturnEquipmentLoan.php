<?php

namespace App\Actions\Estoque;

use App\Models\Estoque\Enums\EquipmentLoanItemStatus;
use App\Models\Estoque\Enums\EquipmentLoanStatus;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use Illuminate\Support\Facades\DB;

class ReturnEquipmentLoan
{
    public function handle(EquipmentLoan $equipmentLoan): bool
    {
        return DB::transaction(function () use ($equipmentLoan) {
            $loan = EquipmentLoan::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($equipmentLoan->id);

            if ($loan->status === EquipmentLoanStatus::Returned) {
                return false;
            }

            Equipment::query()
                ->whereKey($loan->items->pluck('equipment_id')->sort()->values()->all())
                ->lockForUpdate()
                ->get();

            foreach ($loan->items as $item) {
                $item->update([
                    'returned_quantity' => $item->quantity,
                    'status' => EquipmentLoanItemStatus::Returned,
                ]);
            }

            $loan->update([
                'returned_at' => now(),
                'status' => EquipmentLoanStatus::Returned,
            ]);

            return true;
        });
    }
}
