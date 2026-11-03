<?php

namespace App\Actions;

use App\Models\ClassEquipment;
use App\Models\CourseClass;
use App\Models\Equipment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ManageEquipmentStock
{
    public function decrease(int $equipmentId, int $quantity, string $errorKey): void
    {
        DB::transaction(function () use ($equipmentId, $quantity, $errorKey) {
            $equipment = Equipment::withTrashed()->lockForUpdate()->findOrFail($equipmentId);
            $assignments = ClassEquipment::where('equipment_id', $equipmentId)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $available = $assignments->sum('quantity');

            if ($quantity > $available) {
                throw ValidationException::withMessages([
                    $errorKey => "Estoque insuficiente para '{$equipment->name}'. Disponível: {$available}.",
                ]);
            }

            foreach ($assignments as $assignment) {
                if ($quantity <= 0) {
                    break;
                }

                $deduct = min($assignment->quantity, $quantity);
                $assignment->decrement('quantity', $deduct);
                $quantity -= $deduct;
            }
        });
    }

    public function increase(int $equipmentId, int $quantity): void
    {
        DB::transaction(function () use ($equipmentId, $quantity) {
            // O bloqueio do equipamento também protege a criação de um vínculo ausente.
            Equipment::withTrashed()->lockForUpdate()->findOrFail($equipmentId);
            $assignment = ClassEquipment::where('equipment_id', $equipmentId)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($assignment) {
                $assignment->increment('quantity', $quantity);

                return;
            }

            $defaultClass = CourseClass::first();

            if (! $defaultClass) {
                throw ValidationException::withMessages([
                    'stock' => 'Cadastre uma classe antes de devolver o equipamento ao estoque.',
                ]);
            }

            ClassEquipment::create([
                'equipment_id' => $equipmentId,
                'class_id' => $defaultClass->id,
                'quantity' => $quantity,
            ]);
        });
    }
}
