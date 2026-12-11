<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Timbrix\Laravel\TimbrixServiceProvider;
use Timbrix\Webhook;

/**
 * Verifica `X-Webhook-Signature` contra el body crudo con TIMBRIX_WEBHOOK_SECRET.
 * Alias: `timbrix.webhook`.
 */
final class VerifyWebhookSignature
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = TimbrixServiceProvider::secret(config('timbrix.webhook_secret'));
        if ($secret === null) {
            // 500 y no 400: no es culpa de quien envía, y Timbrix debe reintentar
            // cuando el secret ya esté configurado.
            Log::error('TIMBRIX_WEBHOOK_SECRET no está configurado.');

            return new JsonResponse(['error' => 'webhook_secret_missing'], 500);
        }

        $signature = $request->headers->get('X-Webhook-Signature');
        if (!Webhook::verify($request->getContent(), $signature, $secret)) {
            return new JsonResponse(['error' => 'invalid_signature'], 400);
        }

        return $next($request);
    }
}
