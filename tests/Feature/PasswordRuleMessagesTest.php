<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

/**
 * The production password rules must explain themselves in Portuguese,
 * never as raw keys like "validation.password.symbols".
 */
class PasswordRuleMessagesTest extends TestCase
{
    private function messageFor(string $password, Password $rule): string
    {
        $validator = Validator::make(['password' => $password], ['password' => [$rule]]);

        $this->assertTrue($validator->fails());

        return $validator->errors()->first('password');
    }

    public function test_each_password_rule_has_a_portuguese_message(): void
    {
        $this->assertSame('pt', app()->getLocale());

        $cases = [
            'símbolo' => ['SenhaForte2026', Password::min(8)->symbols()],
            'maiúscula' => ['senhaforte-2026', Password::min(8)->mixedCase()],
            'número' => ['SenhaForte-abc', Password::min(8)->numbers()],
            'letra' => ['12345678-!', Password::min(8)->letters()],
        ];

        foreach ($cases as $expected => [$password, $rule]) {
            $message = $this->messageFor($password, $rule);

            $this->assertStringNotContainsString('validation.', $message);
            $this->assertStringContainsString($expected, $message);
            $this->assertStringContainsString('senha', $message);
        }
    }

    public function test_leaked_password_message_is_translated(): void
    {
        $this->assertSame(
            'Esta senha apareceu em um vazamento de dados. Escolha outra senha.',
            __('validation.password.uncompromised', ['attribute' => 'senha']),
        );
    }
}
