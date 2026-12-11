# Timbrix para Laravel

[![Packagist](https://img.shields.io/packagist/v/timbrix/laravel)](https://packagist.org/packages/timbrix/laravel)
[![PHP](https://img.shields.io/packagist/dependency-v/timbrix/laravel/php)](https://packagist.org/packages/timbrix/laravel)
[![Licencia](https://img.shields.io/packagist/l/timbrix/laravel)](LICENSE)
[![CFDI 4.0 México](https://img.shields.io/badge/CFDI-4.0%20M%C3%A9xico-006847)](https://docs.timbrix.mx)

Integración oficial de [Timbrix](https://timbrix.mx) (facturación electrónica CFDI 4.0) para Laravel 10, 11, 12 y 13, sobre [`timbrix/sdk-php`](https://github.com/Timbrix/sdk-php). Documentación completa: [docs.timbrix.mx/sdk-laravel](https://docs.timbrix.mx/sdk-laravel).

## Instalación

```bash
composer require timbrix/laravel
```

```bash
# .env
TIMBRIX_API_KEY=sk_test_...
TIMBRIX_WEBHOOK_SECRET=whsec_...   # solo si recibes webhooks
```

Opcionales: `TIMBRIX_BASE_URL`, `TIMBRIX_TIMEOUT`, `TIMBRIX_MAX_RETRIES`, `TIMBRIX_WEBHOOK_DEDUPE_TTL` (default `86400`) y `TIMBRIX_WEBHOOK_CACHE_STORE`. Para publicar la config: `php artisan vendor:publish --tag=timbrix-config`. La API key no aparece en `config:show` ni en `dd()`.

## Timbrar

```php
use Timbrix\Laravel\Facades\Timbrix;

$invoice = Timbrix::invoices()->create([
    // ...
    'idempotencyKey' => (string) $order->id,
]);
```

Pasa siempre una `idempotencyKey` estable, como el id del pedido. Si timbras desde un job que se reintenta, usa la misma llave en cada intento: sin llave, un reintento puede crear un CFDI duplicado. Los reintentos automáticos son los del SDK; este paquete no agrega reintentos propios.

## Webhooks

```php
// routes/web.php (excluye la ruta de CSRF)
Route::timbrixWebhooks(); // POST /timbrix/webhook
```

```php
use Illuminate\Support\Facades\Event;
use Timbrix\Laravel\Events\WebhookReceived;

Event::listen('timbrix.invoice.stamped', function (WebhookReceived $event) {
    // $event->id, $event->type, $event->payload
});
```

- El middleware `timbrix.webhook` responde `400` si la firma falta o no es válida, y `500` si falta `TIMBRIX_WEBHOOK_SECRET`.
- Cada webhook se dispara como `WebhookReceived` y como `timbrix.{tipo}`. El envío de prueba del panel dispara solo `timbrix.test`.
- Un `X-Webhook-ID` ya procesado responde `200` sin disparar eventos. Si un listener falla, el id no se marca y Timbrix reintenta. Un evento puede llegar dos veces en casos raros: haz tus listeners idempotentes.
- Timbrix intenta cada entrega 3 veces, con un minuto entre intentos, y corta a los 30 s: encola el trabajo pesado de tus listeners.
- La firma no cubre los headers del tipo ni del id. Confirma el estado con el payload (por ejemplo `status`).

## Licencia

MIT
