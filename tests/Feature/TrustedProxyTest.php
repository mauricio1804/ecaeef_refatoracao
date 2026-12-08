<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    private function applyProxyConfig(?string $proxies, string $url): void
    {
        config(['app.trusted_proxies' => $proxies, 'app.url' => $url]);

        $provider = new AppServiceProvider($this->app);
        (fn () => $this->configureProxy())->call($provider);

        Route::get('/_proxy-probe', fn () => [
            'ip' => request()->ip(),
            'secure' => request()->secure(),
            'link' => route('login'),
        ]);
    }

    public function test_behind_the_trusted_proxy_the_real_client_ip_and_https_are_used(): void
    {
        $this->applyProxyConfig('192.168.100.1', 'https://ecaeef.fabsoft.unicentro.br');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.100.1'])
            ->withHeaders(['X-Forwarded-For' => '10.1.2.3', 'X-Forwarded-Proto' => 'https'])
            ->getJson('/_proxy-probe');

        $response->assertJson(['ip' => '10.1.2.3', 'secure' => true]);
        $this->assertStringStartsWith('https://', $response->json('link'));
    }

    public function test_links_stay_on_https_even_without_forwarded_proto(): void
    {
        $this->applyProxyConfig('192.168.100.1', 'https://ecaeef.fabsoft.unicentro.br');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.100.1'])
            ->getJson('/_proxy-probe');

        $this->assertStringStartsWith('https://', $response->json('link'));
    }

    public function test_forwarded_headers_from_an_untrusted_address_are_ignored(): void
    {
        $this->applyProxyConfig('192.168.100.1', 'https://ecaeef.fabsoft.unicentro.br');

        $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.9'])
            ->withHeaders(['X-Forwarded-For' => '10.1.2.3'])
            ->getJson('/_proxy-probe')
            ->assertJson(['ip' => '172.16.0.9']);
    }

    public function test_without_a_proxy_configured_local_http_keeps_working(): void
    {
        $this->applyProxyConfig(null, 'http://localhost:8000');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '10.1.2.3'])
            ->getJson('/_proxy-probe');

        $response->assertJson(['ip' => '127.0.0.1', 'secure' => false]);
        $this->assertStringStartsWith('http://', $response->json('link'));
    }
}
