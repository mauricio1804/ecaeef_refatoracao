<?php

namespace Tests\Feature\Estoque;

use App\Actions\Estoque\CreateEquipmentLoan;
use App\Actions\Estoque\ReturnEquipmentLoan;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Equipment $equipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->equipment = Equipment::query()->create([
            'name' => 'Bola medicinal',
            'description' => 'Bola de 5 kg',
            'asset_number' => 'PAT-001',
            'stock_quantity' => 4,
        ]);
    }

    public function test_list_links_to_edit_and_delete(): void
    {
        $this->actingAs($this->user)
            ->get(route('equipments.index'))
            ->assertOk()
            ->assertSee(route('equipments.edit', $this->equipment), false)
            ->assertSee(route('equipments.destroy', $this->equipment), false);
    }

    public function test_edit_form_is_filled_and_stock_can_be_increased(): void
    {
        $this->actingAs($this->user)
            ->get(route('equipments.edit', $this->equipment))
            ->assertOk()
            ->assertSee('value="PAT-001"', false)
            ->assertSee('Nenhuma unidade emprestada no momento.');

        $this->actingAs($this->user)
            ->put(route('equipments.update', $this->equipment), $this->formData(['stock_quantity' => 10]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('equipments.index'));

        $this->assertSame(10, $this->equipment->fresh()->stock_quantity);
    }

    public function test_equipment_keeps_its_own_asset_number_but_cannot_take_another_ones(): void
    {
        Equipment::query()->create(['name' => 'Colchonete', 'description' => 'Azul', 'asset_number' => 'PAT-002', 'stock_quantity' => 1]);

        $this->actingAs($this->user)
            ->put(route('equipments.update', $this->equipment), $this->formData(['name' => 'Bola medicinal 5kg']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->put(route('equipments.update', $this->equipment), $this->formData(['asset_number' => 'PAT-002']))
            ->assertSessionHasErrors('asset_number');
    }

    public function test_stock_cannot_go_below_the_units_currently_loaned(): void
    {
        $loan = $this->loan(3);

        $this->actingAs($this->user)
            ->get(route('equipments.edit', $this->equipment))
            ->assertSee('3 unidade(s) emprestada(s) no momento');

        $this->actingAs($this->user)
            ->put(route('equipments.update', $this->equipment), $this->formData(['stock_quantity' => 2]))
            ->assertSessionHasErrors('stock_quantity');

        $this->actingAs($this->user)
            ->put(route('equipments.update', $this->equipment), $this->formData(['stock_quantity' => 3]))
            ->assertSessionHasNoErrors();

        app(ReturnEquipmentLoan::class)->handle($loan);

        $this->actingAs($this->user)
            ->put(route('equipments.update', $this->equipment), $this->formData(['stock_quantity' => 1]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->equipment->fresh()->stock_quantity);
    }

    public function test_equipment_with_open_loan_cannot_be_deleted(): void
    {
        $this->loan(1);

        $this->actingAs($this->user)
            ->delete(route('equipments.destroy', $this->equipment))
            ->assertSessionHasErrors('equipment');

        $this->assertNotSoftDeleted($this->equipment);
    }

    public function test_returned_equipment_can_be_deleted_and_old_loans_still_show_it(): void
    {
        $loan = $this->loan(2);
        app(ReturnEquipmentLoan::class)->handle($loan);

        $this->actingAs($this->user)
            ->delete(route('equipments.destroy', $this->equipment))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Equipamento Bola medicinal excluído com sucesso.');

        $this->assertSoftDeleted($this->equipment);
        $this->assertSame('Bola medicinal', $loan->items()->first()->equipment->name);

        $this->actingAs($this->user)
            ->get(route('equipments.index'))
            ->assertDontSee('PAT-001');

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.create'))
            ->assertOk()
            ->assertDontSee('Bola medicinal');

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index'))
            ->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return [
            'name' => 'Bola medicinal',
            'description' => 'Bola de 5 kg',
            'asset_number' => 'PAT-001',
            'stock_quantity' => 4,
            ...$overrides,
        ];
    }

    private function loan(int $quantity): EquipmentLoan
    {
        return app(CreateEquipmentLoan::class)->handle([
            'loanee_name' => 'Carlos Lima',
            'loanee_cpf' => '52998224725',
            'loanee_phone' => '(11) 98765-4321',
            'loaned_at' => now()->toDateTimeString(),
            'due_at' => now()->addDay()->toDateTimeString(),
            'items' => [['equipment_id' => $this->equipment->id, 'quantity' => $quantity]],
        ], $this->user);
    }
}
