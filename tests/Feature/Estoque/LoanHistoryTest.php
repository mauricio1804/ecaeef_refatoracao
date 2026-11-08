<?php

namespace Tests\Feature\Estoque;

use App\Actions\Estoque\CreateEquipmentLoan;
use App\Actions\Estoque\ReturnEquipmentLoan;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-09 10:00:00');
        $this->user = User::factory()->create(['name' => 'Professora Ana']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_open_and_returned_loans_are_split_into_tabs(): void
    {
        $this->loan('Carlos Lima', '52998224725', 'Bola medicinal', '2026-11-20 17:00:00');
        $returned = $this->loan('Beatriz Souza', '11144477735', 'Colchonete', '2026-11-12 17:00:00');
        app(ReturnEquipmentLoan::class)->handle($returned);

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index'))
            ->assertOk()
            ->assertSee('Empréstimos em aberto')
            ->assertSee('Carlos Lima')
            ->assertSee('1× Bola medicinal')
            ->assertDontSee('Beatriz Souza');

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index', ['tab' => 'history']))
            ->assertOk()
            ->assertSee('Histórico de empréstimos')
            ->assertSee('Beatriz Souza')
            ->assertSee('1× Colchonete')
            ->assertSee('09/11/2026 10:00')
            ->assertSee('No prazo')
            ->assertSee('Professora Ana')
            ->assertDontSee('Carlos Lima');
    }

    public function test_history_flags_late_returns_and_open_tab_flags_overdue_loans(): void
    {
        $late = $this->loan('Carlos Lima', '52998224725', 'Bola medicinal', '2026-11-05 17:00:00', '2026-11-01 08:00:00');
        $this->loan('Beatriz Souza', '11144477735', 'Colchonete', '2026-11-06 17:00:00', '2026-11-01 08:00:00');

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index'))
            ->assertSee('Atrasado');

        app(ReturnEquipmentLoan::class)->handle($late);

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index', ['tab' => 'history']))
            ->assertSee('Com atraso');
    }

    public function test_history_is_ordered_by_most_recent_return_and_open_by_nearest_due_date(): void
    {
        $first = $this->loan('Primeiro Devolvido', '52998224725', 'Bola', '2026-11-20 17:00:00');
        $second = $this->loan('Segundo Devolvido', '11144477735', 'Corda', '2026-11-21 17:00:00');
        app(ReturnEquipmentLoan::class)->handle($first);
        Carbon::setTestNow('2026-11-10 10:00:00');
        app(ReturnEquipmentLoan::class)->handle($second);

        $this->loan('Prazo Distante', '39053344705', 'Step', '2026-12-20 17:00:00');
        $this->loan('Prazo Proximo', '80526108011', 'Halter', '2026-11-15 17:00:00');

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index', ['tab' => 'history']))
            ->assertSeeInOrder(['Segundo Devolvido', 'Primeiro Devolvido']);

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index'))
            ->assertSeeInOrder(['Prazo Proximo', 'Prazo Distante']);
    }

    public function test_history_search_finds_loans_by_equipment_even_after_it_was_removed(): void
    {
        $loan = $this->loan('Carlos Lima', '52998224725', 'Bola medicinal', '2026-11-20 17:00:00');
        $other = $this->loan('Beatriz Souza', '11144477735', 'Colchonete', '2026-11-20 17:00:00');
        app(ReturnEquipmentLoan::class)->handle($loan);
        app(ReturnEquipmentLoan::class)->handle($other);
        $loan->items()->first()->equipment->delete();

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index', ['tab' => 'history', 'search' => 'Bola']))
            ->assertSee('Carlos Lima')
            ->assertSee('excluído do estoque')
            ->assertDontSee('Beatriz Souza');
    }

    public function test_search_by_cpf_does_not_leak_other_loans(): void
    {
        $this->loan('Carlos Lima', '52998224725', 'Bola medicinal', '2026-11-20 17:00:00');
        $this->loan('Beatriz Souza', '11144477735', 'Colchonete', '2026-11-20 17:00:00');

        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index', ['search' => '529.982']))
            ->assertSee('Carlos Lima')
            ->assertDontSee('Beatriz Souza');
    }

    public function test_unknown_tab_is_rejected(): void
    {
        $this->actingAs($this->user)
            ->get(route('equipmentLoans.index', ['tab' => 'qualquer']))
            ->assertSessionHasErrors('tab');
    }

    private function loan(string $name, string $cpf, string $equipmentName, string $dueAt, string $loanedAt = '2026-11-09 09:00:00'): EquipmentLoan
    {
        $equipment = Equipment::query()->create([
            'name' => $equipmentName,
            'description' => 'Equipamento de teste',
            'asset_number' => 'PAT-'.(Equipment::withTrashed()->count() + 1),
            'stock_quantity' => 5,
        ]);

        return app(CreateEquipmentLoan::class)->handle([
            'loanee_name' => $name,
            'loanee_cpf' => $cpf,
            'loanee_phone' => '(11) 98765-4321',
            'loaned_at' => $loanedAt,
            'due_at' => $dueAt,
            'items' => [['equipment_id' => $equipment->id, 'quantity' => 1]],
        ], $this->user);
    }
}
