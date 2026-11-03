<?php

namespace App\Livewire\Inventory;

use App\Models\ClassEquipment;
use App\Models\CourseClass;
use App\Models\Equipment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Equipamentos')]
class Index extends Component
{
    public string $tab = 'equipments';

    public string $search = '';

    // Form properties (for assignment)
    public ?ClassEquipment $editingAssignment = null;

    public ?int $equipment_id = null;

    public ?int $class_id = null;

    public int $quantity = 1;

    // Creation toggles
    public bool $isCreatingEquipment = false;

    public bool $isCreatingClass = false;

    // New Entity Properties
    public string $newEquipmentName = '';

    public string $newEquipmentAsset = '';

    public string $newClassName = '';

    // Class Editing
    public ?CourseClass $editingClass = null;

    // Equipment Editing
    public ?Equipment $editingEquipment = null;

    public function rules()
    {
        if ($this->editingClass) {
            return ['newClassName' => 'required|string|max:255'];
        }

        if ($this->editingEquipment) {
            return [
                'newEquipmentName' => 'required|string|max:255',
                'newEquipmentAsset' => 'required|string|max:255|unique:equipments,asset_number,'.$this->editingEquipment->id,
            ];
        }

        $rules = [
            'quantity' => 'required|integer|min:1',
        ];

        if ($this->isCreatingEquipment) {
            $rules['newEquipmentName'] = 'required|string|max:255';
            $rules['newEquipmentAsset'] = 'required|string|max:255|unique:equipments,asset_number';
        } else {
            $rules['equipment_id'] = 'required|exists:equipments,id';
        }

        if ($this->isCreatingClass) {
            $rules['newClassName'] = 'required|string|max:255';
        } else {
            $rules['class_id'] = 'required|exists:classes,id';
        }

        return $rules;
    }

    public function toggleEquipmentCreation()
    {
        $this->isCreatingEquipment = ! $this->isCreatingEquipment;
        $this->reset(['newEquipmentName', 'newEquipmentAsset', 'equipment_id']);
    }

    public function toggleClassCreation()
    {
        $this->isCreatingClass = ! $this->isCreatingClass;
        $this->reset(['newClassName', 'class_id']);
    }

    public function createAssignment(?int $equipmentId = null)
    {
        $this->editingAssignment = null;
        $this->isCreatingEquipment = false;
        $this->isCreatingClass = false;
        $this->reset(['equipment_id', 'class_id', 'quantity', 'newEquipmentName', 'newEquipmentAsset', 'newClassName', 'editingClass']);

        if ($equipmentId) {
            $this->equipment_id = $equipmentId;
        }

        $this->modal('assignment-form')->show();
    }

    public function editAssignment(ClassEquipment $assignment)
    {
        $this->editingAssignment = $assignment;
        $this->equipment_id = $assignment->equipment_id;
        $this->class_id = $assignment->class_id;
        $this->quantity = $assignment->quantity;
        $this->isCreatingEquipment = false;
        $this->isCreatingClass = false;
        $this->modal('assignment-form')->show();
    }

    public function editClass(CourseClass $class)
    {
        $this->editingClass = $class;
        $this->newClassName = $class->name;
        $this->modal('class-form')->show();
    }

    public function createClass()
    {
        $this->editingClass = null;
        $this->newClassName = '';
        $this->modal('class-form')->show();
    }

    public function createEquipment()
    {
        $this->reset(['newEquipmentName', 'newEquipmentAsset', 'class_id', 'quantity', 'isCreatingClass', 'newClassName']);
        $this->modal('equipment-registration')->show();
    }

    public function saveNewEquipment()
    {
        $rules = [
            'newEquipmentName' => 'required|string|max:255',
            'newEquipmentAsset' => 'required|string|max:255|unique:equipments,asset_number',
            'quantity' => 'required|integer|min:1',
        ];

        if ($this->isCreatingClass) {
            $rules['newClassName'] = 'required|string|max:255';
        } else {
            $rules['class_id'] = 'required|exists:classes,id';
        }

        $this->validate($rules);

        // 1. Create Equipment
        $equipment = Equipment::create([
            'name' => $this->newEquipmentName,
            'asset_number' => $this->newEquipmentAsset,
        ]);

        // 2. Handle Class
        if ($this->isCreatingClass) {
            $class = CourseClass::create(['name' => $this->newClassName]);
            $this->class_id = $class->id;
        }

        // 3. Create Assignment
        ClassEquipment::create([
            'equipment_id' => $equipment->id,
            'class_id' => $this->class_id,
            'quantity' => $this->quantity,
        ]);

        $this->modal('equipment-registration')->close();
        $this->reset(['newEquipmentName', 'newEquipmentAsset', 'class_id', 'quantity', 'isCreatingClass', 'newClassName']);
    }

    public function saveClass()
    {
        $this->validate(['newClassName' => 'required|string|max:255']);

        if ($this->editingClass) {
            $this->editingClass->update(['name' => $this->newClassName]);
        } else {
            CourseClass::create(['name' => $this->newClassName]);
        }

        $this->modal('class-form')->close();
        $this->reset(['editingClass', 'newClassName']);
    }

    public function save()
    {
        $this->validate();

        // 1. Handle New Equipment
        if ($this->isCreatingEquipment) {
            $equipment = Equipment::create([
                'name' => $this->newEquipmentName,
                'asset_number' => $this->newEquipmentAsset,
            ]);
            $this->equipment_id = $equipment->id;
        }

        // 2. Handle New Class
        if ($this->isCreatingClass) {
            $class = CourseClass::create([
                'name' => $this->newClassName,
            ]);
            $this->class_id = $class->id;
        }

        // 3. Save Assignment
        if ($this->editingAssignment) {
            $this->editingAssignment->update([
                'equipment_id' => $this->equipment_id,
                'class_id' => $this->class_id,
                'quantity' => $this->quantity,
            ]);
        } else {
            $existing = ClassEquipment::where('equipment_id', $this->equipment_id)
                ->where('class_id', $this->class_id)
                ->first();

            if ($existing) {
                $existing->update(['quantity' => $existing->quantity + $this->quantity]);
            } else {
                ClassEquipment::create([
                    'equipment_id' => $this->equipment_id,
                    'class_id' => $this->class_id,
                    'quantity' => $this->quantity,
                ]);
            }
        }

        $this->modal('assignment-form')->close();
        $this->reset(['equipment_id', 'class_id', 'quantity', 'editingAssignment', 'isCreatingEquipment', 'isCreatingClass', 'newEquipmentName', 'newEquipmentAsset', 'newClassName']);
    }

    public function deleteAssignment(ClassEquipment $assignment)
    {
        $assignment->delete();
    }

    public function deleteEquipment(Equipment $equipment)
    {
        $equipment->delete();
    }

    public function deleteClass(CourseClass $class)
    {
        $class->delete();
    }

    public function editEquipment(Equipment $equipment, ?int $assignmentId = null)
    {
        $this->editingEquipment = $equipment;
        $this->newEquipmentName = $equipment->name;
        $this->newEquipmentAsset = $equipment->asset_number;

        if ($assignmentId) {
            $assignment = ClassEquipment::find($assignmentId);
            $this->editingAssignment = $assignment;
            $this->class_id = $assignment->class_id;
            $this->quantity = $assignment->quantity;
        } else {
            $this->editingAssignment = null;
            $this->class_id = null;
            $this->quantity = 1;
        }

        $this->isCreatingClass = false;
        $this->modal('equipment-edit')->show();
    }

    public function updateEquipment()
    {
        $rules = [
            'newEquipmentName' => 'required|string|max:255',
            'newEquipmentAsset' => 'required|string|max:255|unique:equipments,asset_number,'.$this->editingEquipment->id,
            'quantity' => 'required|integer|min:1',
        ];

        if ($this->isCreatingClass) {
            $rules['newClassName'] = 'required|string|max:255';
        } else {
            $rules['class_id'] = 'required|exists:classes,id';
        }

        $this->validate($rules);

        // 1. Update Equipment
        $this->editingEquipment->update([
            'name' => $this->newEquipmentName,
            'asset_number' => $this->newEquipmentAsset,
        ]);

        // 2. Handle Class Creation
        if ($this->isCreatingClass) {
            $class = CourseClass::create(['name' => $this->newClassName]);
            $this->class_id = $class->id;
        }

        // 3. Update or Create Assignment
        if ($this->editingAssignment) {
            $this->editingAssignment->update([
                'class_id' => $this->class_id,
                'quantity' => $this->quantity,
            ]);
        } else {
            // Check if assignment already exists for this equipment and class (to avoid duplicates)
            $existing = ClassEquipment::where('equipment_id', $this->editingEquipment->id)
                ->where('class_id', $this->class_id)
                ->first();

            if ($existing) {
                $existing->update(['quantity' => $this->quantity]);
            } else {
                ClassEquipment::create([
                    'equipment_id' => $this->editingEquipment->id,
                    'class_id' => $this->class_id,
                    'quantity' => $this->quantity,
                ]);
            }
        }

        $this->modal('equipment-edit')->close();
        $this->reset(['editingEquipment', 'editingAssignment', 'newEquipmentName', 'newEquipmentAsset', 'class_id', 'quantity', 'isCreatingClass', 'newClassName']);
    }

    public function getEquipmentsListProperty(): Collection
    {
        $equipments = Equipment::with(['classes'])
            ->when($this->search, function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('asset_number', 'like', '%'.$this->search.'%')
                    ->orWhereHas('classes', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'));
            })
            ->latest()
            ->get();

        $rows = collect();
        foreach ($equipments as $equipment) {
            if ($equipment->classes->isEmpty()) {
                $rows->push((object) [
                    'id' => 'eq-'.$equipment->id,
                    'equipment' => $equipment,
                    'assignment' => null,
                    'class_name' => '-',
                    'quantity' => 0,
                ]);
            } else {
                foreach ($equipment->classes as $class) {
                    $assignment = ClassEquipment::where('equipment_id', $equipment->id)
                        ->where('class_id', $class->id)
                        ->first();
                    $rows->push((object) [
                        'id' => 'as-'.($assignment?->id ?? uniqid()),
                        'equipment' => $equipment,
                        'assignment' => $assignment,
                        'class_name' => $class->name,
                        'quantity' => $class->pivot->quantity,
                    ]);
                }
            }
        }

        return $rows;
    }

    public function getEquipmentsProperty(): Collection
    {
        return Equipment::orderBy('name')->get();
    }

    public function getClassesProperty(): Collection
    {
        return CourseClass::withCount('equipments')->orderBy('name')->get();
    }

    public function render(): View
    {
        return view('pages.inventory.index');
    }
}
