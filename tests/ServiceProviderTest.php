<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Timbrix\Laravel\Facades\Timbrix;
use Timbrix\Laravel\Support\Secret;
use Timbrix\TimbrixClient;

final class ServiceProviderTest extends TestCase
{
    public function test_resolves_singleton_client_from_api_key(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_abc')]);

        $this->assertInstanceOf(TimbrixClient::class, app(TimbrixClient::class));
        $this->assertSame(app(TimbrixClient::class), app(TimbrixClient::class));
    }

    public function test_facade_exposes_resources(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_abc')]);

        $this->assertSame(app(TimbrixClient::class)->invoices, Timbrix::invoices());
        $this->assertSame(app(TimbrixClient::class)->sat, Timbrix::sat());
    }

    public function test_config_defaults_are_merged(): void
    {
        $this->assertInstanceOf(Secret::class, config('timbrix.api_key'));
        $this->assertInstanceOf(Secret::class, config('timbrix.webhook_secret'));
        $this->assertSame(86400, config('timbrix.webhooks.dedupe_ttl'));
        $this->assertNull(config('timbrix.webhooks.cache_store'));
    }

    /**
     * @return array<string, array{?string}>
     */
    public static function missingKeys(): array
    {
        return ['null' => [null], 'vacía' => [''], 'espacios' => ['   ']];
    }

    #[DataProvider('missingKeys')]
    public function test_missing_api_key_fails_on_resolve_with_clear_message(?string $key): void
    {
        config(['timbrix.api_key' => new Secret($key)]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Falta TIMBRIX_API_KEY en .env.');
        app(TimbrixClient::class);
    }

    public function test_app_boots_without_api_key(): void
    {
        config(['timbrix.api_key' => new Secret(null)]);

        $this->assertTrue($this->app?->isBooted());
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function invalidOptions(): array
    {
        $timeout = 'TIMBRIX_TIMEOUT debe ser un número mayor a 0.';
        $retries = 'TIMBRIX_MAX_RETRIES debe ser un entero mayor o igual a 0.';

        return [
            'timeout texto' => ['timeout', 'abc', $timeout],
            'timeout cero' => ['timeout', '0', $timeout],
            'timeout con unidad' => ['timeout', '30s', $timeout],
            'reintentos texto' => ['max_retries', 'abc', $retries],
            'reintentos negativos' => ['max_retries', '-1', $retries],
            'reintentos decimales' => ['max_retries', '1.5', $retries],
        ];
    }

    #[DataProvider('invalidOptions')]
    public function test_invalid_env_options_name_the_variable(string $key, mixed $value, string $message): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_abc'), "timbrix.$key" => $value]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        app(TimbrixClient::class);
    }

    public function test_env_strings_are_cast_for_the_sdk(): void
    {
        config([
            'timbrix.api_key' => new Secret('sk_test_abc'),
            'timbrix.timeout' => '12.5',
            'timbrix.max_retries' => '0',
            'timbrix.base_url' => '',
        ]);

        $this->assertInstanceOf(TimbrixClient::class, app(TimbrixClient::class));
    }

    public function test_plain_string_api_key_from_old_published_config_still_works(): void
    {
        config(['timbrix.api_key' => 'sk_test_abc']);

        $this->assertInstanceOf(TimbrixClient::class, app(TimbrixClient::class));
    }

    public function test_error_messages_never_contain_the_values(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_SECRETO'), 'timbrix.timeout' => 'sk_test_SECRETO']);

        try {
            app(TimbrixClient::class);
            $this->fail('Se esperaba InvalidArgumentException.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringNotContainsString('SECRETO', $e->getMessage());
        }
    }
}
