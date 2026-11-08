<?php

namespace Tests\Feature\Estoque;

use App\Models\Estoque\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_register_an_equipment(): void
    {
        $response = $this
            ->actingAs(User::factory()->create())
            ->post(route('equipments.store'), [
                'name' => 'Bola medicinal',
                'description' => 'Bola medicinal de cinco quilos',
                'asset_number' => 'PAT-001',
                'stock_quantity' => 4,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('equipments.index'));

        $this->assertDatabaseHas(Equipment::class, [
            'name' => 'Bola medicinal',
            'asset_number' => 'PAT-001',
            'stock_quantity' => 4,
        ]);
    }

    public function test_asset_number_must_be_unique(): void
    {
        Equipment::query()->create([
            'name' => 'Colchonete',
            'description' => 'Colchonete azul',
            'asset_number' => 'PAT-002',
            'stock_quantity' => 10,
        ]);

        $response = $this
            ->actingAs(User::factory()->create())
            ->post(route('equipments.store'), [
                'name' => 'Outro colchonete',
                'description' => 'Colchonete vermelho',
                'asset_number' => 'PAT-002',
                'stock_quantity' => 2,
            ]);

        $response->assertSessionHasErrors('asset_number');
        $this->assertDatabaseCount(Equipment::class, 1);
    }
}
