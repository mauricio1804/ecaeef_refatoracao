<?php

namespace Tests\Feature\Estoque;

use App\Models\Estoque\Enums\EquipmentLoanStatus;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\Estoque\Loanee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentLoanRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_register_a_loan_with_multiple_equipments(): void
    {
        $user = User::factory()->create();
        $firstEquipment = $this->createEquipment('PAT-101', 5);
        $secondEquipment = $this->createEquipment('PAT-102', 3);

        $this->actingAs($user)
            ->get(route('equipmentLoans.create'))
            ->assertOk()
            ->assertSee('PAT-101')
            ->assertSee('Buscar equipamento');

        $response = $this->actingAs($user)->post(route('equipmentLoans.store'), [
            'loanee_name' => 'Maria da Silva',
            'loanee_cpf' => '529.982.247-25',
            'loanee_phone' => '(11) 98765-4321',
            'loaned_at' => '29/08/2026 10:00',
            'due_at' => '30/08/2026 10:00',
            'items' => [
                $firstEquipment->id => [
                    'selected' => '1',
                    'equipment_id' => $firstEquipment->id,
                    'quantity' => 2,
                ],
                $secondEquipment->id => [
                    'selected' => '1',
                    'equipment_id' => $secondEquipment->id,
                    'quantity' => 1,
                ],
            ],
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('equipmentLoans.index'));

        $loanee = Loanee::query()->sole();
        $loan = EquipmentLoan::query()->with('items')->sole();

        $this->assertSame('52998224725', $loanee->cpf);
        $this->assertSame($user->id, $loan->registered_by_id);
        $this->assertSame(EquipmentLoanStatus::Open, $loan->status);
        $this->assertCount(2, $loan->items);
    }

    public function test_loan_cannot_exceed_available_stock(): void
    {
        $equipment = $this->createEquipment('PAT-103', 1);

        $response = $this->actingAs(User::factory()->create())->post(route('equipmentLoans.store'), [
            'loanee_name' => 'João dos Santos',
            'loanee_cpf' => '98765432100',
            'loanee_phone' => '(11) 98888-8888',
            'loaned_at' => '29/08/2026 10:00',
            'due_at' => '30/08/2026 10:00',
            'items' => [
                $equipment->id => [
                    'selected' => '1',
                    'equipment_id' => $equipment->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseCount(EquipmentLoan::class, 0);
        $this->assertDatabaseCount(Loanee::class, 0);
    }

    public function test_user_can_confirm_a_full_return_and_restore_available_stock(): void
    {
        $user = User::factory()->create();
        $equipment = $this->createEquipment('PAT-104', 3);

        $this->actingAs($user)->post(route('equipmentLoans.store'), [
            'loanee_name' => 'Ana Oliveira',
            'loanee_cpf' => '11144477735',
            'loanee_phone' => '(11) 97777-7777',
            'loaned_at' => '29/08/2026 10:00',
            'due_at' => '30/08/2026 10:00',
            'items' => [
                $equipment->id => [
                    'selected' => '1',
                    'equipment_id' => $equipment->id,
                    'quantity' => 2,
                ],
            ],
        ]);

        $this->assertSame(1, Equipment::query()->withAvailability()->findOrFail($equipment->id)->available_quantity);

        $loan = EquipmentLoan::query()->sole();
        $response = $this->patch(route('equipmentLoans.return', $loan));

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('equipmentLoans.index'));

        $this->assertSame(EquipmentLoanStatus::Returned, $loan->refresh()->status);
        $this->assertNotNull($loan->returned_at);
        $this->assertSame(3, Equipment::query()->withAvailability()->findOrFail($equipment->id)->available_quantity);
        $this->assertSame(2, $loan->items()->sole()->returned_quantity);
    }

    private function createEquipment(string $assetNumber, int $stockQuantity): Equipment
    {
        return Equipment::query()->create([
            'name' => "Equipamento {$assetNumber}",
            'description' => 'Equipamento para teste',
            'asset_number' => $assetNumber,
            'stock_quantity' => $stockQuantity,
        ]);
    }
}
