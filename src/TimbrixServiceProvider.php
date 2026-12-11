<?php

declare(strict_types=1);

namespace Timbrix\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Timbrix\Laravel\Http\Controllers\WebhookController;
use Timbrix\Laravel\Http\Middleware\VerifyWebhookSignature;
use Timbrix\Laravel\Support\RedactingCasters;
use Timbrix\Laravel\Support\Secret;
use Timbrix\TimbrixClient;

final class TimbrixServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/timbrix.php', 'timbrix');

        // El cliente se arma la primera vez que alguien lo pide, no al arrancar,
        // así un `php artisan` sin TIMBRIX_API_KEY no truena.
        $this->app->singleton(TimbrixClient::class, function (Application $app): TimbrixClient {
            /** @var Repository $config */
            $config = $app->make('config');

            return new TimbrixClient(self::apiKey($config), self::clientOptions($config));
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/timbrix.php' => $this->app->configPath('timbrix.php'),
        ], 'timbrix-config');

        RedactingCasters::register();

        /** @var Router $router */
        $router = $this->app->make('router');
        $router->aliasMiddleware('timbrix.webhook', VerifyWebhookSignature::class);

        // Ruta opcional: el dev la registra donde quiera con Route::timbrixWebhooks().
        Router::macro('timbrixWebhooks', function (string $uri = 'timbrix/webhook'): Route {
            /** @var Router $this */
            return $this->post($uri, WebhookController::class)
                ->middleware('timbrix.webhook')
                ->name('timbrix.webhook');
        });
    }

    /**
     * Valor de un secreto de la config. Acepta Secret o, por una config
     * publicada a mano, un string. Vacío o solo espacios cuenta como ausente.
     */
    public static function secret(mixed $value): ?string
    {
        if ($value instanceof Secret) {
            return $value->reveal();
        }

        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        return null;
    }

    private static function apiKey(Repository $config): string
    {
        $key = self::secret($config->get('timbrix.api_key'));
        if ($key === null) {
            throw new InvalidArgumentException('Falta TIMBRIX_API_KEY en .env.');
        }

        return $key;
    }

    /**
     * Opciones del SDK desde la config. Los valores de .env llegan como string:
     * se validan antes de convertirlos y se omiten los vacíos.
     *
     * @return array<string, mixed>
     */
    private static function clientOptions(Repository $config): array
    {
        $options = [];

        $baseUrl = $config->get('timbrix.base_url');
        if (!self::isBlank($baseUrl)) {
            $options['baseUrl'] = $baseUrl;
        }

        $timeout = $config->get('timbrix.timeout');
        if (!self::isBlank($timeout)) {
            if (!is_numeric($timeout) || (float) $timeout <= 0) {
                throw new InvalidArgumentException('TIMBRIX_TIMEOUT debe ser un número mayor a 0.');
            }
            $options['timeout'] = (float) $timeout;
        }

        $maxRetries = $config->get('timbrix.max_retries');
        if (!self::isBlank($maxRetries)) {
            $parsed = filter_var($maxRetries, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($parsed === false) {
                throw new InvalidArgumentException('TIMBRIX_MAX_RETRIES debe ser un entero mayor o igual a 0.');
            }
            $options['maxRetries'] = $parsed;
        }

        return $options;
    }

    private static function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
