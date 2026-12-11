<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Events;

/**
 * Webhook de Timbrix ya verificado.
 *
 * Se dispara como evento de clase y también con el nombre `timbrix.{tipo}`
 * (por ejemplo `timbrix.invoice.stamped`). El tipo y el id vienen de los
 * headers, que la firma no cubre: confirma el estado con los datos del payload.
 */
final class WebhookReceived
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly array $payload,
    ) {
    }
}
