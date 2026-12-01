<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DeploymentConfigurationTest extends TestCase
{
    public function test_canonical_cache_store_survives_and_all_stores_are_available(): void
    {
        $this->assertSame('array', config('cache.default'));
        foreach (['array', 'file', 'database', 'redis'] as $store) {
            $this->assertArrayHasKey($store, config('cache.stores'));
        }
        cache()->put('deployment-test', 'ok');
        $this->assertSame('ok', cache()->get('deployment-test'));
    }

    public function test_unknown_client_cannot_spoof_https_urls(): void
    {
        app()->instance('request', Request::create('http://localhost/', 'GET', [], [], [], ['HTTP_X_FORWARDED_PROTO' => 'https', 'REMOTE_ADDR' => '192.0.2.99']));
        (new \App\Providers\AppServiceProvider(app()))->boot();
        Route::get('/deployment-proxy-test', fn (Request $request) => [
            'secure' => $request->isSecure(), 'url' => url('/deployment-proxy-test'),
        ]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.99'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/deployment-proxy-test')
            ->assertOk()->assertJson(['secure' => false, 'url' => 'http://localhost/deployment-proxy-test']);
    }

    public function test_configured_ingress_can_forward_https(): void
    {
        Route::get('/deployment-trusted-test', fn (Request $request) => ['secure' => $request->isSecure()]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/deployment-trusted-test')->assertOk()->assertJson(['secure' => true]);
    }

    public function test_legacy_cache_fallback_and_explicit_redis_databases(): void
    {
        $beforeEnv = $_ENV;
        $beforeServer = $_SERVER;
        try {
            $beforeStore = getenv('CACHE_STORE');
            putenv('CACHE_STORE');
            unset($_ENV['CACHE_STORE'], $_SERVER['CACHE_STORE']);
            $_ENV['CACHE_DRIVER'] = $_SERVER['CACHE_DRIVER'] = 'file';
            $this->assertSame('file', (require base_path('config/cache.php'))['default']);
            putenv('CACHE_STORE=array');
            $_ENV['CACHE_STORE'] = $_SERVER['CACHE_STORE'] = 'array';
            $this->assertSame('array', (require base_path('config/cache.php'))['default']);
            $_ENV['REDIS_DB'] = $_SERVER['REDIS_DB'] = '4';
            $_ENV['REDIS_CACHE_DB'] = $_SERVER['REDIS_CACHE_DB'] = '5';
            $redis = (require base_path('config/database.php'))['redis'];
            $this->assertSame('4', $redis['default']['database']);
            $this->assertSame('5', $redis['cache']['database']);
        } finally {
            putenv($beforeStore === false ? 'CACHE_STORE' : 'CACHE_STORE='.$beforeStore);
            $_ENV = $beforeEnv;
            $_SERVER = $beforeServer;
        }
    }

    public function test_wildcard_proxy_trust_is_rejected(): void
    {
        $beforeEnv = $_ENV;
        $beforeServer = $_SERVER;
        try {
            $_ENV['TRUSTED_PROXIES'] = $_SERVER['TRUSTED_PROXIES'] = '*';
            $this->expectException(\InvalidArgumentException::class);
            require base_path('config/trustedproxy.php');
        } finally {
            $_ENV = $beforeEnv;
            $_SERVER = $beforeServer;
        }
    }
}
