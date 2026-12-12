<?php

namespace Tests\Feature\Payments;

use App\Contracts\PaymentServiceInterface;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebhookSignatureTest extends TestCase
{
    private const SECRET = 'whsec_test_only';

    private const BODY = '{"type":"checkout.paid","data":{"id":"cs_signature_test"}}';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment_gateway.webhook_secret' => self::SECRET,
        ]);
    }

    public function test_missing_signature_returns_401(): void
    {
        $this->mock(PaymentServiceInterface::class)
            ->shouldNotReceive('handleWebhook');

        $this->sendWebhook()->assertUnauthorized();
    }

    public function test_invalid_signature_returns_401(): void
    {
        $this->mock(PaymentServiceInterface::class)
            ->shouldNotReceive('handleWebhook');

        $this->sendWebhook('invalid-signature')
            ->assertUnauthorized();
    }

    public function test_valid_signature_returns_200(): void
    {
        $payload = json_decode(self::BODY, true);

        $this->mock(PaymentServiceInterface::class)
            ->shouldReceive('handleWebhook')
            ->once()
            ->with($payload);

        $signature = hash_hmac('sha256', self::BODY, self::SECRET);

        $this->sendWebhook($signature)
            ->assertOk()
            ->assertExactJson(['received' => true]);
    }

    private function sendWebhook(?string $signature = null): TestResponse
    {
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ];

        if ($signature !== null) {
            $headers['HTTP_X_MOCK_SIGNATURE'] = $signature;
        }

        return $this->call(
            'POST',
            route('payments.webhook'),
            [],
            [],
            [],
            $headers,
            self::BODY
        );
    }
}