<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Http\Controllers;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use stdClass;
use Timbrix\Laravel\Events\WebhookReceived;

/**
 * Recibe los webhooks ya verificados por `timbrix.webhook` y los dispara como
 * eventos de Laravel, sin procesar dos veces el mismo `X-Webhook-ID`.
 *
 * Si un listener falla o el proceso muere a la mitad, el id no queda marcado y
 * el reintento de Timbrix lo vuelve a procesar: un evento puede llegar dos
 * veces, pero no se pierde.
 */
final class WebhookController
{
    private const LOCK_SECONDS = 120;

    public function __invoke(Request $request): JsonResponse
    {
        $id = trim((string) $request->headers->get('X-Webhook-ID', ''));
        $type = trim((string) $request->headers->get('X-Webhook-Event', ''));
        $payload = self::decodeObject($request->getContent());
        if ($id === '' || $type === '' || $payload === null) {
            return new JsonResponse(['error' => 'invalid_payload'], 400);
        }

        $store = self::store();
        $processedKey = "timbrix:webhook:processed:{$id}";
        if ($store->has($processedKey)) {
            return self::duplicate();
        }

        $locks = $store->getStore();
        if (!$locks instanceof LockProvider) {
            throw new RuntimeException('El store de caché de los webhooks de Timbrix debe soportar locks.');
        }

        $lock = $locks->lock("timbrix:webhook:lock:{$id}", self::LOCK_SECONDS);
        if (!$lock->get()) {
            return new JsonResponse(['error' => 'in_progress'], 409);
        }

        try {
            // Otra entrega del mismo id pudo terminar entre la revisión y el lock.
            // @phpstan-ignore if.alwaysFalse (phpstan no sabe que otro proceso escribe el caché)
            if ($store->has($processedKey)) {
                return self::duplicate();
            }

            self::dispatch(new WebhookReceived($id, $type, $payload));

            $store->put($processedKey, true, self::dedupeTtl());
        } finally {
            $lock->release();
        }

        return new JsonResponse(['received' => true]);
    }

    private static function dispatch(WebhookReceived $event): void
    {
        // El webhook de prueba del panel trae el tipo del primer evento suscrito:
        // se dispara aparte para que no parezca, por ejemplo, un timbrado real.
        if (($event->payload['test'] ?? null) === true) {
            Event::dispatch('timbrix.test', [$event]);

            return;
        }

        Event::dispatch($event);
        Event::dispatch("timbrix.{$event->type}", [$event]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decodeObject(string $raw): ?array
    {
        $decoded = json_decode($raw);
        if (!$decoded instanceof stdClass) {
            return null;
        }

        /** @var array<string, mixed> */
        return json_decode($raw, true);
    }

    private static function store(): Repository
    {
        $name = config('timbrix.webhooks.cache_store');

        return Cache::store(is_string($name) && $name !== '' ? $name : null);
    }

    private static function dedupeTtl(): int
    {
        $ttl = config('timbrix.webhooks.dedupe_ttl');

        return is_numeric($ttl) && (int) $ttl > 0 ? (int) $ttl : 86400;
    }

    private static function duplicate(): JsonResponse
    {
        return new JsonResponse(['received' => true, 'duplicate' => true]);
    }
}
