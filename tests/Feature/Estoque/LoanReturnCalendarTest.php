<?php

namespace Tests\Feature\Estoque;

use App\Actions\Estoque\CreateEquipmentLoan;
use App\Models\Estoque\Enums\EquipmentLoanStatus;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanReturnCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-09 10:00:00');
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_calendar_shows_the_due_date_of_loans_in_baby_blue(): void
    {
        $this->loan('2026-11-20 17:00:00', 'Bola medicinal', 2);
        $this->loan('2026-12-20 09:00:00', 'Colchonete', 1); // fora da grade de novembro (que vai até 05/12)

        $this->actingAs($this->user)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('data-loan-return', false)
            ->assertSee('data-loan-due-at="20/11/2026 17:00"', false)
            ->assertSee('2× Bola medicinal')
            ->assertSee('bg-sky-100', false)
            ->assertDontSee('1× Colchonete');
    }

    public function test_loan_registered_by_another_user_also_appears(): void
    {
        $this->loan('2026-11-20 17:00:00', 'Bola medicinal', 1, User::factory()->create());

        $this->actingAs($this->user)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertSee('1× Bola medicinal');
    }

    public function test_return_can_be_confirmed_from_the_calendar_and_goes_back_to_it(): void
    {
        $loan = $this->loan('2026-11-20 17:00:00', 'Bola medicinal', 2);

        $this->actingAs($this->user)
            ->patch(route('equipmentLoans.return', $loan), ['from' => 'calendar', 'month' => '2026-11'])
            ->assertRedirect(route('appointments.index', ['month' => '2026-11']))
            ->assertSessionHas('status', 'Devolução confirmada e equipamentos liberados no estoque.');

        $this->assertSame(EquipmentLoanStatus::Returned, $loan->fresh()->status);

        $this->actingAs($this->user)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertSee('Devolvido')
            ->assertSee('data-loan-returned-at="09/11/2026 10:00"', false);
    }

    public function test_return_from_the_loans_page_still_goes_back_to_the_loans_page(): void
    {
        $loan = $this->loan('2026-11-20 17:00:00', 'Bola medicinal', 2);

        $this->actingAs($this->user)
            ->patch(route('equipmentLoans.return', $loan))
            ->assertRedirect(route('equipmentLoans.index'));
    }

    public function test_overdue_open_loan_is_flagged(): void
    {
        $this->loan('2026-11-05 17:00:00', 'Bola medicinal', 1, loanedAt: '2026-11-01 08:00:00');

        $this->actingAs($this->user)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertSee('Atrasado')
            ->assertSee('data-loan-overdue="1"', false);
    }

    private function loan(string $dueAt, string $equipmentName, int $quantity, ?User $by = null, string $loanedAt = '2026-11-09 09:00:00'): EquipmentLoan
    {
        $equipment = Equipment::query()->create([
            'name' => $equipmentName,
            'description' => 'Equipamento de teste',
            'asset_number' => 'PAT-'.Equipment::query()->count(),
            'stock_quantity' => 10,
        ]);

        return app(CreateEquipmentLoan::class)->handle([
            'loanee_name' => 'Carlos Lima',
            'loanee_cpf' => '52998224725',
            'loanee_phone' => '(11) 98765-4321',
            'loaned_at' => $loanedAt,
            'due_at' => $dueAt,
            'items' => [['equipment_id' => $equipment->id, 'quantity' => $quantity]],
        ], $by ?? $this->user);
    }
}
