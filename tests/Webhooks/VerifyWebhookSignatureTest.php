<?php

declare(strict_types=1);

namespace Timbrix\Laravel\Tests\Webhooks;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Mockery;
use Mockery\MockInterface;
use Timbrix\Laravel\Support\Secret;

final class VerifyWebhookSignatureTest extends WebhookTestCase
{
    private const BODY = '{"uuid":"f1b2"}';

    public function test_rejects_missing_signature_with_400(): void
    {
        $this->sendWebhook(self::BODY, [], null)
            ->assertStatus(400)
            ->assertExactJson(['error' => 'invalid_signature']);
    }

    public function test_rejects_wrong_signature_with_400(): void
    {
        $this->sendWebhook(self::BODY, [], 'otro_secret')->assertStatus(400);
    }

    public function test_rejects_signature_of_a_different_body_with_400(): void
    {
        $signature = 'sha256=' . hash_hmac('sha256', '{"uuid":"otro"}', self::SECRET);

        $this->sendWebhook(self::BODY, ['X-Webhook-Signature' => $signature])->assertStatus(400);
    }

    public function test_accepts_valid_signature(): void
    {
        $this->sendWebhook(self::BODY)->assertOk();
    }

    public function test_missing_secret_returns_500_and_logs_without_values(): void
    {
        config(['timbrix.webhook_secret' => new Secret(null)]);
        /** @var MockInterface $log */
        $log = Log::spy();

        $this->sendWebhook(self::BODY)
            ->assertStatus(500)
            ->assertExactJson(['error' => 'webhook_secret_missing']);

        $log->shouldHaveReceived('error')
            ->once()
            ->with(Mockery::on(fn ($message): bool => $message === 'TIMBRIX_WEBHOOK_SECRET no está configurado.'));
    }

    public function test_invalid_signature_dispatches_no_events(): void
    {
        Event::fake();

        $this->sendWebhook(self::BODY, [], 'otro_secret');

        $this->assertNoTimbrixEvents();
    }
}
