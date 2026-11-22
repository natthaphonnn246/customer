<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class ProductionRuntimeValidationTest extends TestCase
{
    private function validate(array $overrides = []): Process
    {
        $process = new Process([PHP_BINARY, dirname(__DIR__, 2).'/docker/production/validate-runtime.php'], null, array_merge([
            'APP_ENV' => 'production', 'APP_DEBUG' => 'false',
            'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
            'APP_URL' => 'https://customer.example.com',
            'DB_CONNECTION' => 'mysql', 'DB_HOST' => 'unused.invalid',
            'DB_DATABASE' => 'test_only', 'DB_USERNAME' => 'test_only', 'DB_PASSWORD' => 'test_only',
            'REDIS_HOST' => 'unused.invalid', 'REDIS_PREFIX' => 'customer_database_',
            'CACHE_STORE' => 'redis', 'CACHE_PREFIX' => 'customer_cache_',
            'QUEUE_CONNECTION' => 'redis', 'SESSION_DRIVER' => 'redis',
            'SESSION_COOKIE' => 'customer_session', 'SESSION_SECURE_COOKIE' => 'true',
            'REDIS_QUEUE_RETRY_AFTER' => '360', 'MAIL_MAILER' => 'log',
            'DB_URL' => false, 'DATABASE_URL' => false, 'REDIS_URL' => false,
            'TRUSTED_PROXIES' => '', 'REDIS_DB' => '0', 'REDIS_CACHE_DB' => '1',
            'QUEUE_WORKER_ENABLED' => false, 'SCHEDULER_ENABLED' => false,
        ], $overrides));
        $process->run();

        return $process;
    }

    public function test_valid_environment_needs_no_external_services(): void
    {
        $this->assertTrue($this->validate()->isSuccessful());
    }

    public function test_invalid_cache_and_retry_are_rejected_without_values(): void
    {
        foreach ([['CACHE_STORE' => 'invalid-sensitive-value'], ['REDIS_QUEUE_RETRY_AFTER' => '300'], ['TRUSTED_PROXIES' => '*'], ['APP_KEY' => 'bad-sensitive-key'], ['SCHEDULER_ENABLED' => 'yes']] as $overrides) {
            $process = $this->validate($overrides);
            $this->assertFalse($process->isSuccessful());
            $this->assertStringContainsString('Runtime configuration error:', $process->getErrorOutput());
            $this->assertStringNotContainsString('sensitive', $process->getErrorOutput());
        }
    }

    public static function invalidExplicitSettings(): array
    {
        return [
            'same zero databases' => [['REDIS_DB' => '0', 'REDIS_CACHE_DB' => '0']],
            'same normalized databases' => [['REDIS_DB' => '00', 'REDIS_CACHE_DB' => '0']],
            'zero MySQL port' => [['DB_PORT' => '0']],
            'zero Redis port' => [['REDIS_PORT' => '0']],
            'zero worker flag' => [['QUEUE_WORKER_ENABLED' => '0']],
            'zero scheduler flag' => [['SCHEDULER_ENABLED' => '0']],
            'empty MySQL port' => [['DB_PORT' => '']],
            'empty Redis port' => [['REDIS_PORT' => '']],
            'empty Redis default database' => [['REDIS_DB' => '']],
            'empty Redis cache database' => [['REDIS_CACHE_DB' => '']],
            'empty Redis retry' => [['REDIS_QUEUE_RETRY_AFTER' => '']],
        ];
    }

    #[DataProvider('invalidExplicitSettings')]
    public function test_invalid_settings_are_not_treated_as_missing(array $overrides): void
    {
        $this->assertFalse($this->validate($overrides)->isSuccessful());
    }

    public function test_distinct_databases_one_and_zero_are_valid(): void
    {
        $this->assertTrue($this->validate(['REDIS_DB' => '1', 'REDIS_CACHE_DB' => '0'])->isSuccessful());
    }
}
