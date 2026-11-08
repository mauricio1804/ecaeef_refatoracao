<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WaitingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaitingListWhatsAppContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_selected_person_is_redirected_to_whatsapp_with_prefilled_message(): void
    {
        $waitingList = WaitingList::query()->create([
            'name' => 'Maria da Silva',
            'priority' => 1,
            'phone' => '(11) 99999-9999',
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('waitingLists.index'))
            ->assertOk()
            ->assertSee('Abrir WhatsApp de Maria da Silva')
            ->assertDontSee(
                'action="'.route('waitingLists.contactViaWhatsApp').'" target="_blank"',
                false,
            );

        $response = $this
            ->actingAs($user)
            ->post(route('waitingLists.contactViaWhatsApp'), [
                'waiting_list_id' => $waitingList->id,
            ]);

        $message = 'Olá, Maria da Silva! Tudo bem? Entramos em contato sobre a lista de espera da Clínica Escola de Educação Física.';

        $response->assertRedirect('https://wa.me/5511999999999?text='.rawurlencode($message));
        $this->assertNotNull($waitingList->refresh()->contacted_at);
    }

    public function test_invalid_phone_does_not_open_whatsapp_or_mark_contact(): void
    {
        $waitingList = WaitingList::query()->create([
            'name' => 'Telefone inválido',
            'priority' => 1,
            'phone' => '123',
        ]);

        $response = $this
            ->from(route('waitingLists.index'))
            ->actingAs(User::factory()->create())
            ->post(route('waitingLists.contactViaWhatsApp'), [
                'waiting_list_id' => $waitingList->id,
            ]);

        $response
            ->assertRedirect(route('waitingLists.index'))
            ->assertSessionHasErrors('waiting_list_id');

        $this->assertNull($waitingList->refresh()->contacted_at);
    }

    public function test_user_can_choose_the_alternative_contact_for_whatsapp(): void
    {
        $waitingList = WaitingList::query()->create([
            'name' => 'Pessoa com dois contatos',
            'priority' => 1,
            'phone' => '(11) 99999-9999',
            'other_contact' => '(21) 98888-7777',
        ]);

        $response = $this
            ->actingAs(User::factory()->create())
            ->postJson(route('waitingLists.contactViaWhatsApp'), [
                'waiting_list_id' => $waitingList->id,
                'contact_source' => 'other_contact',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('url', fn (string $url): bool => str_starts_with(
                $url,
                'https://wa.me/5521988887777?text=',
            ));
        $this->assertNotNull($waitingList->refresh()->contacted_at);
    }

    public function test_multiple_selected_people_can_be_marked_as_contacted_without_opening_whatsapp(): void
    {
        $first = WaitingList::query()->create([
            'name' => 'Primeira pessoa',
            'priority' => 1,
            'phone' => '11999999999',
        ]);
        $second = WaitingList::query()->create([
            'name' => 'Segunda pessoa',
            'priority' => 2,
            'phone' => '11888888888',
        ]);

        $response = $this
            ->actingAs(User::factory()->create())
            ->patch(route('waitingLists.markSelectedAsContacted'), [
                'waiting_list_ids' => [$first->id, $second->id],
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('waitingLists.index'));

        $this->assertNotNull($first->refresh()->contacted_at);
        $this->assertNotNull($second->refresh()->contacted_at);
    }

    public function test_waiting_list_separates_pending_and_contacted_people_into_tabs(): void
    {
        WaitingList::query()->create([
            'name' => 'Pessoa pendente',
            'priority' => 1,
            'phone' => '11999999999',
        ]);
        WaitingList::query()->create([
            'name' => 'Pessoa contatada',
            'priority' => 2,
            'phone' => '11888888888',
            'contacted_at' => now(),
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('waitingLists.index'))
            ->assertOk()
            ->assertSee('Pessoa pendente')
            ->assertDontSee('Pessoa contatada');

        $this->get(route('waitingLists.index', ['tab' => 'contacted']))
            ->assertOk()
            ->assertSee('Pessoa contatada')
            ->assertDontSee('Pessoa pendente');
    }
}
