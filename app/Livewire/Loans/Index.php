<?php

namespace App\Livewire\Loans;

use App\Actions\ManageEquipmentStock;
use App\Enums\LoanItemStatus;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\Loanee;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Empréstimos')]
class Index extends Component
{
    public string $tab = 'loans';

    public string $search = '';

    // Loan creation properties
    public ?int $loanee_id = null;

    public string $loaned_at = '';

    public string $returns_at = '';

    public bool $isCreatingLoanee = false;

    public string $newLoaneeName = '';

    public string $newLoaneeDocument = '';

    public string $newLoaneeContact = '';

    /**
     * Dynamic items array: [['equipment_id' => int|null, 'quantity' => int]]
     */
    public array $loanItems = [];

    // Loanee management properties
    public ?Loanee $editingLoanee = null;

    public string $loaneeName = '';

    public string $loaneeDocument = '';

    public string $loaneeContact = '';

    // Loan Return & Details modal
    public ?EquipmentLoan $selectedLoan = null;

    public function mount(): void
    {
        $this->loaned_at = now()->format('Y-m-d');
        $this->returns_at = now()->addDays(7)->format('Y-m-d');
        $this->resetLoanItems();
    }

    public function resetLoanItems(): void
    {
        $this->loanItems = [
            ['equipment_id' => '', 'quantity' => 1],
        ];
    }

    public function addLoanItem(): void
    {
        $this->loanItems[] = ['equipment_id' => '', 'quantity' => 1];
    }

    public function removeLoanItem(int $index): void
    {
        if (count($this->loanItems) > 1) {
            unset($this->loanItems[$index]);
            $this->loanItems = array_values($this->loanItems);
        }
    }

    public function toggleLoaneeCreation(): void
    {
        $this->isCreatingLoanee = ! $this->isCreatingLoanee;
        $this->reset(['newLoaneeName', 'newLoaneeDocument', 'newLoaneeContact', 'loanee_id']);
    }

    public function createLoan(): void
    {
        $this->reset(['loanee_id', 'newLoaneeName', 'newLoaneeDocument', 'newLoaneeContact', 'isCreatingLoanee']);
        $this->loaned_at = now()->format('Y-m-d');
        $this->returns_at = now()->addDays(7)->format('Y-m-d');
        $this->resetLoanItems();
        $this->modal('loan-form')->show();
    }

    public function saveLoan(ManageEquipmentStock $stock): void
    {
        $rules = [
            'loaned_at' => 'required|date',
            'returns_at' => 'nullable|date|after_or_equal:loaned_at',
            'loanItems' => 'required|array|min:1',
            'loanItems.*.equipment_id' => 'required|exists:equipments,id',
            'loanItems.*.quantity' => 'required|integer|min:1',
        ];

        if ($this->isCreatingLoanee) {
            $rules['newLoaneeName'] = 'required|string|max:255';
            $rules['newLoaneeDocument'] = 'nullable|string|max:255';
            $rules['newLoaneeContact'] = 'nullable|string|max:255';
        } else {
            $rules['loanee_id'] = 'required|exists:loanees,id';
        }

        $this->validate($rules);

        DB::transaction(function () use ($stock) {
            $loaneeId = $this->loanee_id;
            if ($this->isCreatingLoanee) {
                $loanee = Loanee::create([
                    'name' => $this->newLoaneeName,
                    'document_number' => $this->newLoaneeDocument ?: null,
                    'contact' => $this->newLoaneeContact ?: null,
                ]);
                $loaneeId = $loanee->id;
            }

            $loan = EquipmentLoan::create([
                'loanee_id' => $loaneeId,
                'loaned_at' => $this->loaned_at,
                'returns_at' => $this->returns_at ?: null,
            ]);

            foreach ($this->loanItems as $index => $item) {
                $stock->decrease($item['equipment_id'], $item['quantity'], "loanItems.{$index}.quantity");

                $loan->items()->create([
                    'equipment_id' => $item['equipment_id'],
                    'quantity' => $item['quantity'],
                    'status' => LoanItemStatus::BORROWED,
                ]);
            }
        });

        $this->modal('loan-form')->close();
        $this->reset(['loanee_id', 'newLoaneeName', 'newLoaneeDocument', 'newLoaneeContact', 'isCreatingLoanee']);
        $this->resetLoanItems();
    }

    public function viewLoan(EquipmentLoan $loan): void
    {
        $this->resetValidation('stock');
        $this->selectedLoan = $loan->load(['loanee', 'items.equipment']);
        $this->modal('loan-details')->show();
    }

    public function updateItemStatus(int $itemId, int $statusValue, ManageEquipmentStock $stock): void
    {
        $this->resetValidation('stock');
        $newStatus = LoanItemStatus::tryFrom($statusValue);
        if ($newStatus === null) {
            return;
        }

        DB::transaction(function () use ($itemId, $newStatus, $stock) {
            $item = EquipmentLoanItem::whereKey($itemId)->lockForUpdate()->first();
            if (! $item || $item->status === $newStatus) {
                return;
            }

            if ($newStatus === LoanItemStatus::RETURNED) {
                $stock->increase($item->equipment_id, $item->quantity);
            } elseif ($item->status === LoanItemStatus::RETURNED) {
                $stock->decrease($item->equipment_id, $item->quantity, 'stock');
            }

            $item->update(['status' => $newStatus]);
        });

        if ($this->selectedLoan) {
            $this->selectedLoan->refresh()->load(['loanee', 'items.equipment']);
        }
    }

    public function returnAllItems(int $loanId, ManageEquipmentStock $stock): void
    {
        $this->resetValidation('stock');

        DB::transaction(function () use ($loanId, $stock) {
            $items = EquipmentLoanItem::where('loan_id', $loanId)
                ->where('status', '!=', LoanItemStatus::RETURNED)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($items as $item) {
                $stock->increase($item->equipment_id, $item->quantity);
                $item->update(['status' => LoanItemStatus::RETURNED]);
            }
        });

        if ($this->selectedLoan) {
            $this->selectedLoan->refresh()->load(['loanee', 'items.equipment']);
        }
    }

    public function deleteLoan(EquipmentLoan $loan, ManageEquipmentStock $stock): void
    {
        $this->resetValidation('stock');

        DB::transaction(function () use ($loan, $stock) {
            foreach ($loan->items()->orderBy('id')->lockForUpdate()->get() as $item) {
                if ($item->status !== LoanItemStatus::RETURNED) {
                    $stock->increase($item->equipment_id, $item->quantity);
                }
                $item->delete();
            }
            $loan->delete();
        });
    }

    public function createLoanee(): void
    {
        $this->editingLoanee = null;
        $this->loaneeName = '';
        $this->loaneeDocument = '';
        $this->loaneeContact = '';
        $this->modal('loanee-form')->show();
    }

    public function editLoanee(Loanee $loanee): void
    {
        $this->editingLoanee = $loanee;
        $this->loaneeName = $loanee->name;
        $this->loaneeDocument = $loanee->document_number ?? '';
        $this->loaneeContact = $loanee->contact ?? '';
        $this->modal('loanee-form')->show();
    }

    public function saveLoanee(): void
    {
        $this->validate([
            'loaneeName' => 'required|string|max:255',
            'loaneeDocument' => 'nullable|string|max:255',
            'loaneeContact' => 'nullable|string|max:255',
        ]);

        if ($this->editingLoanee) {
            $this->editingLoanee->update([
                'name' => $this->loaneeName,
                'document_number' => $this->loaneeDocument ?: null,
                'contact' => $this->loaneeContact ?: null,
            ]);
        } else {
            Loanee::create([
                'name' => $this->loaneeName,
                'document_number' => $this->loaneeDocument ?: null,
                'contact' => $this->loaneeContact ?: null,
            ]);
        }

        $this->modal('loanee-form')->close();
        $this->reset(['editingLoanee', 'loaneeName', 'loaneeDocument', 'loaneeContact']);
    }

    public function deleteLoanee(Loanee $loanee): void
    {
        $loanee->delete();
    }

    public function getLoansProperty(): Collection
    {
        return EquipmentLoan::with(['loanee', 'items.equipment'])
            ->when($this->search, function ($query) {
                $query->whereHas('loanee', function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('document_number', 'like', '%'.$this->search.'%')
                        ->orWhere('contact', 'like', '%'.$this->search.'%');
                })->orWhereHas('items.equipment', function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('asset_number', 'like', '%'.$this->search.'%');
                });
            })
            ->latest('loaned_at')
            ->get();
    }

    public function getLoaneesProperty(): Collection
    {
        return Loanee::withCount('loans')
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('document_number', 'like', '%'.$this->search.'%')
                    ->orWhere('contact', 'like', '%'.$this->search.'%');
            })
            ->orderBy('name')
            ->get();
    }

    public function getEquipmentsListProperty(): Collection
    {
        return Equipment::with('classes')->orderBy('name')->get();
    }

    public function render(): View
    {
        return view('pages.loans.index');
    }
}
