<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests\Webhooks;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Timbrix\Laravel\Events\WebhookReceived;
use Timbrix\Laravel\Support\Secret;
use Timbrix\Laravel\Tests\TestCase;

abstract class WebhookTestCase extends TestCase
{
    protected const SECRET = 'whsec_test';

    protected function defineEnvironment($app): void
    {
        $app['config']->set('timbrix.webhook_secret', new Secret(self::SECRET));
        $app['config']->set('cache.default', 'array');
    }

    /**
     * @param Router $router
     */
    protected function defineRoutes($router): void
    {
        // @phpstan-ignore method.notFound (macro registrado por TimbrixServiceProvider)
        $router->timbrixWebhooks();
    }

    /**
     * Ninguno de los eventos del paquete se disparó. No usa assertNothingDispatched
     * porque Laravel dispara sus propios eventos en cada request.
     */
    protected function assertNoTimbrixEvents(): void
    {
        Event::assertNotDispatched(WebhookReceived::class);
        Event::assertNotDispatched('timbrix.invoice.stamped');
        Event::assertNotDispatched('timbrix.test');
    }

    /**
     * Envía un webhook firmado. `$headers` sobrescribe los defaults; un valor
     * `null` quita el header.
     *
     * @param array<string, ?string> $headers
     * @return TestResponse
     */
    protected function sendWebhook(string $raw, array $headers = [], ?string $secret = self::SECRET): TestResponse
    {
        $headers += [
            'X-Webhook-ID' => 'abc',
            'X-Webhook-Event' => 'invoice.stamped',
            'X-Webhook-Signature' => $secret === null ? null : 'sha256=' . hash_hmac('sha256', $raw, $secret),
        ];

        $server = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $name => $value) {
            if ($value !== null) {
                $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
            }
        }

        return $this->call('POST', '/timbrix/webhook', [], [], [], $server, $raw);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, ?string> $headers
     * @return TestResponse
     */
    protected function signedPost(array $body, array $headers = []): TestResponse
    {
        return $this->sendWebhook((string) json_encode($body), $headers);
    }
}
