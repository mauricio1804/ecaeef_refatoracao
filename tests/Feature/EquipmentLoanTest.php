<?php

namespace Tests\Feature;

use App\Enums\LoanItemStatus;
use App\Livewire\Loans\Index;
use App\Models\CourseClass;
use App\Models\Equipment;
use App\Models\EquipmentLoan;
use App\Models\EquipmentLoanItem;
use App\Models\Loanee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EquipmentLoanTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected CourseClass $defaultClass;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->defaultClass = CourseClass::factory()->create();
    }

    public function test_loans_page_is_accessible_by_authenticated_user(): void
    {
        $this->actingAs($this->user)
            ->get(route('loans.index'))
            ->assertStatus(200);
    }

    public function test_loans_page_is_not_accessible_by_guest(): void
    {
        $this->get(route('loans.index'))
            ->assertRedirect(route('login'));
    }

    public function test_can_create_loanee(): void
    {
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('loaneeName', 'Carlos Silva')
            ->set('loaneeDocument', '111.222.333-44')
            ->set('loaneeContact', '(11) 99999-8888')
            ->call('saveLoanee');

        $this->assertDatabaseHas('loanees', [
            'name' => 'Carlos Silva',
            'document_number' => '111.222.333-44',
            'contact' => '(11) 99999-8888',
        ]);
    }

    public function test_can_update_loanee(): void
    {
        $loanee = Loanee::factory()->create([
            'name' => 'Nome Antigo',
            'contact' => '1234',
        ]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('editLoanee', $loanee->id)
            ->set('loaneeName', 'Nome Atualizado')
            ->set('loaneeContact', '5678')
            ->call('saveLoanee');

        $this->assertDatabaseHas('loanees', [
            'id' => $loanee->id,
            'name' => 'Nome Atualizado',
            'contact' => '5678',
        ]);
    }

    public function test_can_delete_loanee(): void
    {
        $loanee = Loanee::factory()->create();

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('deleteLoanee', $loanee->id);

        $this->assertSoftDeleted('loanees', [
            'id' => $loanee->id,
        ]);
    }

    public function test_can_create_equipment_loan_and_reduce_stock(): void
    {
        $loanee = Loanee::factory()->create();
        $eq1 = Equipment::factory()->create();
        $eq2 = Equipment::factory()->create();

        $eq1->classes()->attach($this->defaultClass, ['quantity' => 5]);
        $eq2->classes()->attach($this->defaultClass, ['quantity' => 3]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('loanee_id', $loanee->id)
            ->set('loaned_at', '2026-08-18')
            ->set('returns_at', '2026-08-25')
            ->set('loanItems', [
                ['equipment_id' => $eq1->id, 'quantity' => 2],
                ['equipment_id' => $eq2->id, 'quantity' => 1],
            ])
            ->call('saveLoan');

        $this->assertDatabaseHas('equipment_loans', [
            'loanee_id' => $loanee->id,
            'loaned_at' => '2026-08-18 00:00:00',
            'returns_at' => '2026-08-25 00:00:00',
        ]);

        $this->assertDatabaseHas('equipment_loan_items', [
            'equipment_id' => $eq1->id,
            'quantity' => 2,
            'status' => LoanItemStatus::BORROWED->value,
        ]);

        $this->assertDatabaseHas('equipment_loan_items', [
            'equipment_id' => $eq2->id,
            'quantity' => 1,
            'status' => LoanItemStatus::BORROWED->value,
        ]);

        // Verify stock was reduced
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq1->id,
            'class_id' => $this->defaultClass->id,
            'quantity' => 3, // 5 - 2 = 3
        ]);

        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq2->id,
            'class_id' => $this->defaultClass->id,
            'quantity' => 2, // 3 - 1 = 2
        ]);
    }

    public function test_cannot_create_loan_with_insufficient_stock(): void
    {
        $loanee = Loanee::factory()->create();
        $eq = Equipment::factory()->create();
        $eq->classes()->attach($this->defaultClass, ['quantity' => 2]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('loanee_id', $loanee->id)
            ->set('loaned_at', '2026-08-18')
            ->set('loanItems', [
                ['equipment_id' => $eq->id, 'quantity' => 5],
            ])
            ->call('saveLoan')
            ->assertHasErrors(['loanItems.0.quantity']);

        $this->assertDatabaseCount('equipment_loans', 0);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq->id,
            'quantity' => 2,
        ]);
    }

    public function test_can_create_equipment_loan_with_new_loanee(): void
    {
        $eq = Equipment::factory()->create();
        $eq->classes()->attach($this->defaultClass, ['quantity' => 5]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('isCreatingLoanee', true)
            ->set('newLoaneeName', 'Ana Souza')
            ->set('newLoaneeDocument', '999.888.777-66')
            ->set('newLoaneeContact', 'ana@email.com')
            ->set('loaned_at', '2026-08-18')
            ->set('loanItems', [
                ['equipment_id' => $eq->id, 'quantity' => 3],
            ])
            ->call('saveLoan');

        $this->assertDatabaseHas('loanees', [
            'name' => 'Ana Souza',
            'document_number' => '999.888.777-66',
        ]);

        $loanee = Loanee::where('name', 'Ana Souza')->first();

        $this->assertDatabaseHas('equipment_loans', [
            'loanee_id' => $loanee->id,
        ]);

        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq->id,
            'quantity' => 2, // 5 - 3 = 2
        ]);
    }

    public function test_can_update_item_status_and_return_all_items_restores_stock(): void
    {
        $loan = EquipmentLoan::factory()->create();
        $eq1 = Equipment::factory()->create();
        $eq2 = Equipment::factory()->create();

        $eq1->classes()->attach($this->defaultClass, ['quantity' => 0]);
        $eq2->classes()->attach($this->defaultClass, ['quantity' => 1]);

        $item1 = EquipmentLoanItem::factory()->create([
            'loan_id' => $loan->id,
            'equipment_id' => $eq1->id,
            'quantity' => 2,
            'status' => LoanItemStatus::BORROWED,
        ]);

        $item2 = EquipmentLoanItem::factory()->create([
            'loan_id' => $loan->id,
            'equipment_id' => $eq2->id,
            'quantity' => 3,
            'status' => LoanItemStatus::BORROWED,
        ]);

        // Returning item 1
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('updateItemStatus', $item1->id, LoanItemStatus::RETURNED->value);

        $this->assertDatabaseHas('equipment_loan_items', [
            'id' => $item1->id,
            'status' => LoanItemStatus::RETURNED->value,
        ]);

        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq1->id,
            'quantity' => 2, // 0 + 2 = 2
        ]);

        // Return all items for loan (item2)
        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('returnAllItems', $loan->id);

        $this->assertDatabaseHas('equipment_loan_items', [
            'id' => $item2->id,
            'status' => LoanItemStatus::RETURNED->value,
        ]);

        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq2->id,
            'quantity' => 4, // 1 + 3 = 4
        ]);
    }

    public function test_deleting_loan_restores_borrowed_stock(): void
    {
        $loan = EquipmentLoan::factory()->create();
        $eq = Equipment::factory()->create();
        $eq->classes()->attach($this->defaultClass, ['quantity' => 1]);

        $item = EquipmentLoanItem::factory()->create([
            'loan_id' => $loan->id,
            'equipment_id' => $eq->id,
            'quantity' => 4,
            'status' => LoanItemStatus::BORROWED,
        ]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('deleteLoan', $loan->id);

        $this->assertSoftDeleted('equipment_loans', [
            'id' => $loan->id,
        ]);

        $this->assertSoftDeleted('equipment_loan_items', [
            'id' => $item->id,
        ]);

        // Stock restored: 1 + 4 = 5
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $eq->id,
            'quantity' => 5,
        ]);
    }

    public function test_duplicate_equipment_rows_cannot_exceed_stock_and_roll_back_new_loanee(): void
    {
        $equipment = Equipment::factory()->create();
        $equipment->classes()->attach($this->defaultClass, ['quantity' => 3]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('isCreatingLoanee', true)
            ->set('newLoaneeName', 'Novo Tomador')
            ->set('loanItems', [
                ['equipment_id' => $equipment->id, 'quantity' => 2],
                ['equipment_id' => $equipment->id, 'quantity' => 2],
            ])
            ->call('saveLoan')
            ->assertHasErrors(['loanItems.1.quantity']);

        $this->assertDatabaseCount('loanees', 0);
        $this->assertDatabaseCount('equipment_loans', 0);
        $this->assertDatabaseCount('equipment_loan_items', 0);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $equipment->id,
            'quantity' => 3,
        ]);
    }

    public function test_loan_can_deduct_stock_from_multiple_classes(): void
    {
        $equipment = Equipment::factory()->create();
        $otherClass = CourseClass::factory()->create();
        $loanee = Loanee::factory()->create();
        $equipment->classes()->attach($this->defaultClass, ['quantity' => 2]);
        $equipment->classes()->attach($otherClass, ['quantity' => 3]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('loanee_id', $loanee->id)
            ->set('loanItems', [
                ['equipment_id' => (string) $equipment->id, 'quantity' => '4'],
            ])
            ->call('saveLoan')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $equipment->id,
            'class_id' => $this->defaultClass->id,
            'quantity' => 0,
        ]);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $equipment->id,
            'class_id' => $otherClass->id,
            'quantity' => 1,
        ]);
    }

    public function test_reopening_returned_item_requires_sufficient_stock(): void
    {
        $item = EquipmentLoanItem::factory()->create([
            'quantity' => 2,
            'status' => LoanItemStatus::RETURNED,
        ]);
        $item->equipment->classes()->attach($this->defaultClass, ['quantity' => 1]);

        $component = Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('viewLoan', $item->loan_id)
            ->call('updateItemStatus', $item->id, LoanItemStatus::BORROWED->value)
            ->assertHasErrors(['stock'])
            ->assertSee('Estoque insuficiente');

        $this->assertSame(LoanItemStatus::RETURNED, $item->fresh()->status);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $item->equipment_id,
            'quantity' => 1,
        ]);

        $item->equipment->classes()->updateExistingPivot($this->defaultClass->id, ['quantity' => 2]);

        $component->call('updateItemStatus', $item->id, LoanItemStatus::BORROWED->value)
            ->assertHasNoErrors();

        $this->assertSame(LoanItemStatus::BORROWED, $item->fresh()->status);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $item->equipment_id,
            'quantity' => 0,
        ]);
    }

    public function test_returning_and_deleting_same_loan_does_not_restore_stock_twice(): void
    {
        $item = EquipmentLoanItem::factory()->create(['quantity' => 2]);
        $item->equipment->classes()->attach($this->defaultClass, ['quantity' => 0]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('updateItemStatus', $item->id, LoanItemStatus::RETURNED->value)
            ->call('updateItemStatus', $item->id, LoanItemStatus::RETURNED->value)
            ->call('returnAllItems', $item->loan_id)
            ->call('deleteLoan', $item->loan_id)
            ->assertHasNoErrors();

        $this->assertSoftDeleted('equipment_loans', ['id' => $item->loan_id]);
        $this->assertSoftDeleted('equipment_loan_items', ['id' => $item->id]);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $item->equipment_id,
            'quantity' => 2,
        ]);
    }

    public function test_returning_item_recreates_missing_stock_assignment(): void
    {
        $item = EquipmentLoanItem::factory()->create(['quantity' => 2]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('returnAllItems', $item->loan_id)
            ->assertHasNoErrors();

        $this->assertSame(LoanItemStatus::RETURNED, $item->fresh()->status);
        $this->assertDatabaseHas('class_equipments', [
            'equipment_id' => $item->equipment_id,
            'class_id' => $this->defaultClass->id,
            'quantity' => 2,
        ]);
    }

    public function test_return_fails_without_a_class_and_preserves_item_status(): void
    {
        $this->defaultClass->delete();
        $item = EquipmentLoanItem::factory()->create(['quantity' => 2]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->call('viewLoan', $item->loan_id)
            ->call('returnAllItems', $item->loan_id)
            ->assertHasErrors(['stock'])
            ->assertSee('Cadastre uma classe antes de devolver o equipamento ao estoque.');

        $this->assertSame(LoanItemStatus::BORROWED, $item->fresh()->status);
        $this->assertDatabaseCount('class_equipments', 0);
    }

    public function test_can_search_loans_by_loanee_and_equipment(): void
    {
        $loanee1 = Loanee::factory()->create(['name' => 'Maria Oliveira']);
        $loanee2 = Loanee::factory()->create(['name' => 'João Pereira']);

        $eq1 = Equipment::factory()->create(['name' => 'Caneleira 5kg']);
        $eq2 = Equipment::factory()->create(['name' => 'Cinto de Tração']);

        $loan1 = EquipmentLoan::factory()->create(['loanee_id' => $loanee1->id]);
        EquipmentLoanItem::factory()->create(['loan_id' => $loan1->id, 'equipment_id' => $eq1->id]);

        $loan2 = EquipmentLoan::factory()->create(['loanee_id' => $loanee2->id]);
        EquipmentLoanItem::factory()->create(['loan_id' => $loan2->id, 'equipment_id' => $eq2->id]);

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('search', 'Maria')
            ->assertSee('Maria Oliveira')
            ->assertDontSee('João Pereira');

        Livewire::actingAs($this->user)
            ->test(Index::class)
            ->set('search', 'Cinto')
            ->assertSee('João Pereira')
            ->assertDontSee('Maria Oliveira');
    }
}
