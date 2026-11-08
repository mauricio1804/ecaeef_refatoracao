<?php

namespace App\Actions\Estoque;

use App\Models\Estoque\ClassEquipmentAllocation;
use App\Models\Estoque\Enums\EquipmentLoanItemStatus;
use App\Models\Estoque\Enums\EquipmentLoanStatus;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\Estoque\EquipmentLoanItem;
use App\Models\Estoque\Loanee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateEquipmentLoan
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $registeredBy): EquipmentLoan
    {
        return DB::transaction(function () use ($data, $registeredBy) {
            $items = collect($data['items'])->sortBy('equipment_id')->values();
            $equipmentIds = $items->pluck('equipment_id')->all();

            $equipments = Equipment::query()
                ->whereKey($equipmentIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $index => $item) {
                $equipment = $equipments->get($item['equipment_id']);
                $availableQuantity = $this->availableQuantity($equipment);

                if ($item['quantity'] > $availableQuantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "O equipamento {$equipment->name} possui apenas {$availableQuantity} unidade(s) disponível(is).",
                    ]);
                }
            }

            $loanee = Loanee::withTrashed()
                ->where('cpf', $data['loanee_cpf'])
                ->lockForUpdate()
                ->first();

            if ($loanee) {
                $loanee->restore();
                $loanee->update([
                    'name' => $data['loanee_name'],
                    'phone' => $data['loanee_phone'],
                ]);
            } else {
                $loanee = Loanee::query()->create([
                    'name' => $data['loanee_name'],
                    'cpf' => $data['loanee_cpf'],
                    'phone' => $data['loanee_phone'],
                ]);
            }

            $loan = EquipmentLoan::query()->create([
                'loanee_id' => $loanee->id,
                'registered_by_id' => $registeredBy->id,
                'loaned_at' => $data['loaned_at'],
                'due_at' => $data['due_at'],
                'status' => EquipmentLoanStatus::Open,
            ]);

            $loan->items()->createMany($items->map(fn ($item) => [
                'equipment_id' => $item['equipment_id'],
                'quantity' => $item['quantity'],
                'returned_quantity' => 0,
                'status' => EquipmentLoanItemStatus::Loaned,
            ])->all());

            return $loan;
        });
    }

    private function availableQuantity(Equipment $equipment): int
    {
        $unavailableStatuses = [
            EquipmentLoanItemStatus::Loaned->value,
            EquipmentLoanItemStatus::PartiallyReturned->value,
            EquipmentLoanItemStatus::Lost->value,
        ];

        $loanedQuantity = EquipmentLoanItem::query()
            ->where('equipment_id', $equipment->id)
            ->whereIn('status', $unavailableStatuses)
            ->sum(DB::raw('quantity - returned_quantity'));

        $allocatedQuantity = ClassEquipmentAllocation::query()
            ->where('equipment_id', $equipment->id)
            ->sum('quantity');

        return max(0, $equipment->stock_quantity - $loanedQuantity - $allocatedQuantity);
    }
}
