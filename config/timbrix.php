<?php

declare(strict_types=1);

use Timbrix\Laravel\Support\Secret;

return [

    /*
    | API key de Timbrix (sk_test_... para sandbox, sk_live_... para producción).
    | Va envuelta en Secret para que no se imprima en config:show ni en dd().
    */
    'api_key' => Secret::fromEnv('TIMBRIX_API_KEY'),

    /*
    | Secret del webhook que creaste en el panel. Lo usa el middleware
    | timbrix.webhook para verificar la firma de cada entrega.
    */
    'webhook_secret' => Secret::fromEnv('TIMBRIX_WEBHOOK_SECRET'),

    /*
    | Opcionales. Si se dejan vacías, el SDK usa sus defaults. Los reintentos
    | los decide el SDK: un POST de timbrado sin idempotencyKey nunca se reintenta.
    */
    'base_url' => env('TIMBRIX_BASE_URL'),
    'timeout' => env('TIMBRIX_TIMEOUT'),
    'max_retries' => env('TIMBRIX_MAX_RETRIES'),

    'webhooks' => [
        // Segundos que se recuerda un X-Webhook-ID ya procesado.
        'dedupe_ttl' => (int) env('TIMBRIX_WEBHOOK_DEDUPE_TTL', 86400),

        // Store de caché para la deduplicación. null usa el store por default.
        'cache_store' => env('TIMBRIX_WEBHOOK_CACHE_STORE'),
    ],

];
