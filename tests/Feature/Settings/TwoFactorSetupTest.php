<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\TwoFactorSetupModal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TwoFactorSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_requires_a_valid_code_on_the_server(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(TwoFactorSetupModal::class, ['requiresConfirmation' => true])
            ->set('code', '123')
            ->call('confirmTwoFactor')
            ->assertHasErrors(['code' => 'size'])
            ->set('code', '123456')
            ->call('confirmTwoFactor')
            ->assertHasErrors(['code']);

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
    }
}
