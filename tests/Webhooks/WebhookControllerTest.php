<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests\Webhooks;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Timbrix\Laravel\Events\WebhookReceived;

final class WebhookControllerTest extends WebhookTestCase
{
    private int $calls = 0;

    private function countListener(): void
    {
        Event::listen('timbrix.invoice.stamped', function (): void {
            $this->calls++;
        });
    }

    public function test_dispatches_class_event_and_named_event(): void
    {
        Event::fake();

        $this->signedPost(['uuid' => 'f1b2'])->assertOk()->assertExactJson(['received' => true]);

        $matches = fn (WebhookReceived $e): bool => $e->id === 'abc'
            && $e->type === 'invoice.stamped'
            && $e->payload === ['uuid' => 'f1b2'];
        Event::assertDispatched(WebhookReceived::class, $matches);
        Event::assertDispatched('timbrix.invoice.stamped', function (string $name, mixed $payload) use ($matches): bool {
            $event = is_array($payload) ? ($payload[0] ?? null) : $payload;

            return $event instanceof WebhookReceived && $matches($event);
        });
    }

    public function test_test_delivery_dispatches_only_timbrix_test(): void
    {
        Event::fake();

        $this->signedPost(['test' => true, 'message' => 'Webhook de prueba'])->assertOk();

        Event::assertDispatched('timbrix.test');
        Event::assertNotDispatched(WebhookReceived::class);
        Event::assertNotDispatched('timbrix.invoice.stamped');
    }

    public function test_duplicate_id_is_acknowledged_without_dispatching(): void
    {
        $this->countListener();

        $this->signedPost(['uuid' => 'f1b2'])->assertOk();
        $this->signedPost(['uuid' => 'f1b2'])->assertOk()->assertExactJson(['received' => true, 'duplicate' => true]);

        $this->assertSame(1, $this->calls);
    }

    public function test_failed_listener_returns_500_and_allows_retry(): void
    {
        Event::listen('timbrix.invoice.stamped', function (): void {
            $this->calls++;
            if ($this->calls === 1) {
                throw new RuntimeException('falla del listener');
            }
        });

        $this->signedPost(['uuid' => 'f1b2'])->assertStatus(500);
        $this->signedPost(['uuid' => 'f1b2'])->assertOk()->assertExactJson(['received' => true]);

        $this->assertSame(2, $this->calls);
    }

    public function test_concurrent_delivery_gets_409(): void
    {
        $this->countListener();
        $lock = Cache::lock('timbrix:webhook:lock:abc', 120);
        $this->assertTrue((bool) $lock->get());

        $this->signedPost(['uuid' => 'f1b2'])->assertStatus(409)->assertExactJson(['error' => 'in_progress']);

        $this->assertSame(0, $this->calls);
        $lock->release();
    }

    /**
     * @return array<string, array{array<string, null>}>
     */
    public static function missingHeaders(): array
    {
        return [
            'sin id' => [['X-Webhook-ID' => null]],
            'sin evento' => [['X-Webhook-Event' => null]],
        ];
    }

    /**
     * @param array<string, null> $headers
     */
    #[DataProvider('missingHeaders')]
    public function test_missing_id_or_event_header_returns_400(array $headers): void
    {
        Event::fake();

        $this->signedPost(['uuid' => 'f1b2'], $headers)->assertStatus(400)->assertExactJson(['error' => 'invalid_payload']);

        $this->assertNoTimbrixEvents();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonObjectBodies(): array
    {
        return [
            'lista' => ['[1,2]'],
            'texto' => ['"texto"'],
            'null' => ['null'],
            'no es JSON' => ['{uuid'],
        ];
    }

    #[DataProvider('nonObjectBodies')]
    public function test_non_object_json_body_returns_400(string $raw): void
    {
        Event::fake();

        $this->sendWebhook($raw)->assertStatus(400)->assertExactJson(['error' => 'invalid_payload']);

        $this->assertNoTimbrixEvents();
    }

    public function test_empty_object_body_is_valid(): void
    {
        $this->sendWebhook('{}')->assertOk();
    }

    public function test_processed_key_respects_dedupe_ttl(): void
    {
        config(['timbrix.webhooks.dedupe_ttl' => 60]);

        $this->signedPost(['uuid' => 'f1b2'])->assertOk();
        $this->assertTrue(Cache::has('timbrix:webhook:processed:abc'));

        Carbon::setTestNow(Carbon::now()->addSeconds(61));
        $this->assertFalse(Cache::has('timbrix:webhook:processed:abc'));
        Carbon::setTestNow();
    }

    public function test_uses_configured_cache_store(): void
    {
        config(['cache.stores.webhooks' => ['driver' => 'array'], 'timbrix.webhooks.cache_store' => 'webhooks']);

        $this->signedPost(['uuid' => 'f1b2'])->assertOk();

        $this->assertTrue(Cache::store('webhooks')->has('timbrix:webhook:processed:abc'));
        $this->assertFalse(Cache::store('array')->has('timbrix:webhook:processed:abc'));
    }

    public function test_macro_registers_named_post_route_with_middleware(): void
    {
        $route = Route::getRoutes()->getByName('timbrix.webhook');

        $this->assertNotNull($route);
        $this->assertSame('timbrix/webhook', $route->uri());
        $this->assertContains('POST', $route->methods());
        $this->assertContains('timbrix.webhook', $route->gatherMiddleware());
    }
}
