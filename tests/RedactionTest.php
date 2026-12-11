<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\PendingCommand;
use InvalidArgumentException;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Timbrix\Laravel\Support\Secret;
use Timbrix\TimbrixClient;

final class RedactionTest extends TestCase
{
    protected function tearDown(): void
    {
        if ($this->app !== null) {
            @unlink($this->app->getCachedConfigPath());
        }
        parent::tearDown();
    }

    private function dump(mixed $value): string
    {
        $dumper = new CliDumper();
        $dumper->setColors(false);

        return (string) $dumper->dump((new VarCloner())->cloneVar($value), true);
    }

    public function test_dd_of_client_does_not_show_api_key(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_SECRETO')]);

        $output = $this->dump(app(TimbrixClient::class));

        $this->assertStringNotContainsString('SECRETO', $output);
        $this->assertStringContainsString('[redacted]', $output);
    }

    public function test_dd_of_config_does_not_show_secrets(): void
    {
        config([
            'timbrix.api_key' => new Secret('sk_test_SECRETO'),
            'timbrix.webhook_secret' => new Secret('whsec_SECRETO'),
        ]);

        $this->assertStringNotContainsString('SECRETO', $this->dump(config('timbrix')));
    }

    public function test_config_show_does_not_print_secrets(): void
    {
        if (!array_key_exists('config:show', Artisan::all())) {
            $this->markTestSkipped('config:show no existe en esta versión de Laravel.');
        }

        config(['timbrix.api_key' => new Secret('sk_test_SECRETO')]);

        $command = $this->artisan('config:show', ['config' => 'timbrix']);
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command->doesntExpectOutputToContain('SECRETO')->assertSuccessful()->run();
    }

    public function test_config_cache_round_trip_keeps_key_usable(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_abc')]);
        $path = $this->app?->getCachedConfigPath() ?? '';

        file_put_contents($path, '<?php return ' . var_export(config()->all(), true) . ';' . PHP_EOL);
        /** @var array{timbrix: array{api_key: mixed}} $cached */
        $cached = require $path;

        $this->assertInstanceOf(Secret::class, $cached['timbrix']['api_key']);
        $this->assertSame('sk_test_abc', $cached['timbrix']['api_key']->reveal());

        config(['timbrix' => $cached['timbrix']]);
        $this->app?->forgetInstance(TimbrixClient::class);
        $this->assertInstanceOf(TimbrixClient::class, app(TimbrixClient::class));
    }

    public function test_config_cache_command_succeeds(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_abc')]);

        $command = $this->artisan('config:cache');
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command->assertSuccessful()->run();
        $this->assertFileExists($this->app?->getCachedConfigPath() ?? '');
    }

    public function test_exception_trace_does_not_contain_key(): void
    {
        config(['timbrix.api_key' => new Secret('sk_test_SECRETO'), 'timbrix.timeout' => '0']);

        try {
            app(TimbrixClient::class);
            $this->fail('Se esperaba InvalidArgumentException.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringNotContainsString('SECRETO', (string) $e);
            $this->assertStringNotContainsString('SECRETO', $e->getTraceAsString());
        }
    }
}
