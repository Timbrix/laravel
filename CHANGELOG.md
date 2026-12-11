# timbrix/laravel

## 0.1.0

### Minor Changes

- f89410d: Primera versión de `timbrix/laravel` (TIM-312), el paquete de Laravel 10 a 13 sobre `timbrix/sdk-php`. Incluye:

  - service provider con auto-discovery;
  - config desde `.env`, con la API key oculta en `config:show` y en `dd()`;
  - el facade `Timbrix`;
  - el middleware `timbrix.webhook`, que verifica la firma;
  - la ruta `Route::timbrixWebhooks()`, que dispara cada webhook como evento de Laravel (`WebhookReceived` y `timbrix.{tipo}`), con deduplicación por `X-Webhook-ID`.
